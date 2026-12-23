package com.envsogo.kiosk;

import android.util.Base64;
import android.util.Log;

import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.EOFException;
import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.ServerSocket;
import java.net.Socket;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.HashMap;
import java.util.Map;
import java.util.concurrent.CompletableFuture;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;

/**
 * Embedded LAN HTTP + WebSocket server running on the Master Kiosk smartphone.
 * - POST /api/lan/classify : receives cropped bottle frames from Terminal slots (2..5)
 *   and waits for Master WebView AI queue result via resolveClassifyResult().
 * - GET /ws : RFC 6455 WebSocket for Terminal heartbeats & status sync.
 */
public class KioskLanServer {
    private static final String TAG = "KioskLanServer";
    private static final String WS_GUID = "258EAFA5-E914-47DA-95CA-C5AB0DC85B11";

    public interface Listener {
        void onClassifyRequest(String requestJson);
        void onTerminalStatus(String statusJson);
    }

    private final int port;
    private final Listener listener;
    private final ExecutorService executor = Executors.newCachedThreadPool();
    private final ConcurrentHashMap<String, CompletableFuture<String>> pendingRequests = new ConcurrentHashMap<>();
    private volatile boolean running = false;
    private ServerSocket serverSocket;

    public KioskLanServer(int port, Listener listener) {
        this.port = port;
        this.listener = listener;
    }

    public synchronized void start() throws IOException {
        if (running) return;
        serverSocket = new ServerSocket(port);
        serverSocket.setReuseAddress(true);
        running = true;

        executor.execute(() -> {
            Log.i(TAG, "Kiosk LAN server listening on port " + port);
            while (running) {
                try {
                    Socket client = serverSocket.accept();
                    executor.execute(() -> handleClient(client));
                } catch (IOException e) {
                    if (running) Log.w(TAG, "Accept error: " + e.getMessage());
                }
            }
        });
    }

    public synchronized void stop() {
        running = false;
        if (serverSocket != null) {
            try { serverSocket.close(); } catch (IOException ignored) {}
            serverSocket = null;
        }
        for (CompletableFuture<String> future : pendingRequests.values()) {
            future.complete("{\"success\":false,\"error\":\"server_stopped\"}");
        }
        pendingRequests.clear();
    }

    public boolean isRunning() {
        return running;
    }

    public void resolveClassifyResult(String requestId, String resultJson) {
        if (requestId == null) return;
        CompletableFuture<String> future = pendingRequests.remove(requestId);
        if (future != null) {
            future.complete(resultJson);
        }
    }

    private void handleClient(Socket socket) {
        try {
            socket.setSoTimeout(30000);
            InputStream in = socket.getInputStream();
            OutputStream out = socket.getOutputStream();

            String requestLine = readLineAscii(in);
            if (requestLine == null || requestLine.isEmpty()) {
                socket.close();
                return;
            }

            String[] parts = requestLine.split(" ");
            String method = parts.length > 0 ? parts[0].toUpperCase() : "GET";
            String path = parts.length > 1 ? parts[1] : "/";

            Map<String, String> headers = new HashMap<>();
            String line;
            while ((line = readLineAscii(in)) != null && !line.isEmpty()) {
                int idx = line.indexOf(':');
                if (idx > 0) {
                    headers.put(line.substring(0, idx).trim().toLowerCase(), line.substring(idx + 1).trim());
                }
            }

            String upgrade = headers.getOrDefault("upgrade", "");
            if ("websocket".equalsIgnoreCase(upgrade)) {
                handleWebSocket(socket, in, out, headers);
                return;
            }

            if ("OPTIONS".equals(method)) {
                writeHttpResponse(out, 204, "text/plain", "");
                socket.close();
                return;
            }

            int contentLength = 0;
            if (headers.containsKey("content-length")) {
                try {
                    contentLength = Integer.parseInt(headers.get("content-length"));
                } catch (NumberFormatException ignored) {}
            }

            byte[] bodyBytes = contentLength > 0 ? readExactBytes(in, Math.min(contentLength, 4 * 1024 * 1024)) : new byte[0];
            String body = new String(bodyBytes, StandardCharsets.UTF_8);

            if ("GET".equals(method) && path.startsWith("/api/lan/health")) {
                writeHttpResponse(out, 200, "application/json", "{\"ok\":true,\"role\":\"master\",\"port\":" + port + "}");
                socket.close();
                return;
            }

            if ("POST".equals(method) && path.startsWith("/api/lan/classify")) {
                String requestId = "req-" + System.nanoTime();
                try {
                    JSONObject obj = new JSONObject(body);
                    if (obj.has("request_id") && !obj.getString("request_id").isEmpty()) {
                        requestId = obj.getString("request_id");
                    } else {
                        obj.put("request_id", requestId);
                        body = obj.toString();
                    }
                } catch (Exception e) {
                    writeHttpResponse(out, 400, "application/json", "{\"success\":false,\"error\":\"invalid_json\"}");
                    socket.close();
                    return;
                }

                CompletableFuture<String> future = new CompletableFuture<>();
                pendingRequests.put(requestId, future);
                listener.onClassifyRequest(body);

                try {
                    String resultJson = future.get(15, TimeUnit.SECONDS);
                    writeHttpResponse(out, 200, "application/json", resultJson);
                } catch (Exception timeoutEx) {
                    pendingRequests.remove(requestId);
                    writeHttpResponse(out, 504, "application/json", "{\"success\":false,\"error\":\"master_ai_timeout\"}");
                }
                socket.close();
                return;
            }

            writeHttpResponse(out, 404, "application/json", "{\"success\":false,\"error\":\"not_found\"}");
            socket.close();
        } catch (Exception e) {
            Log.w(TAG, "Client handler error: " + e.getMessage());
            try { socket.close(); } catch (IOException ignored) {}
        }
    }

    private void handleWebSocket(Socket socket, InputStream in, OutputStream out, Map<String, String> headers) throws Exception {
        String key = headers.get("sec-websocket-key");
        if (key == null) {
            socket.close();
            return;
        }
        MessageDigest sha1 = MessageDigest.getInstance("SHA-1");
        byte[] hash = sha1.digest((key + WS_GUID).getBytes(StandardCharsets.UTF_8));
        String accept = Base64.encodeToString(hash, Base64.NO_WRAP);

        String handshake = "HTTP/1.1 101 Switching Protocols\r\n"
                + "Upgrade: websocket\r\n"
                + "Connection: Upgrade\r\n"
                + "Sec-WebSocket-Accept: " + accept + "\r\n\r\n";
        out.write(handshake.getBytes(StandardCharsets.UTF_8));
        out.flush();

        socket.setSoTimeout(60000);
        while (running && !socket.isClosed()) {
            int b1 = in.read();
            if (b1 == -1) break;
            int b2 = in.read();
            if (b2 == -1) break;

            int opcode = b1 & 0x0F;
            boolean masked = (b2 & 0x80) != 0;
            long payloadLen = b2 & 0x7F;
            if (payloadLen == 126) {
                byte[] ext = readExactBytes(in, 2);
                payloadLen = ((ext[0] & 0xFF) << 8) | (ext[1] & 0xFF);
            } else if (payloadLen == 127) {
                byte[] ext = readExactBytes(in, 8);
                payloadLen = 0;
                for (int i = 0; i < 8; i++) {
                    payloadLen = (payloadLen << 8) | (ext[i] & 0xFF);
                }
            }

            byte[] maskKey = masked ? readExactBytes(in, 4) : null;
            if (payloadLen > 2 * 1024 * 1024) break;

            byte[] payload = payloadLen > 0 ? readExactBytes(in, (int) payloadLen) : new byte[0];
            if (masked && maskKey != null) {
                for (int i = 0; i < payload.length; i++) {
                    payload[i] = (byte) (payload[i] ^ maskKey[i % 4]);
                }
            }

            if (opcode == 0x8) {
                break; // Close frame
            } else if (opcode == 0x9) {
                sendWsFrame(out, 0xA, payload); // Pong
            } else if (opcode == 0x1) {
                String text = new String(payload, StandardCharsets.UTF_8);
                listener.onTerminalStatus(text);
            }
        }
        try { socket.close(); } catch (IOException ignored) {}
    }

    private void sendWsFrame(OutputStream out, int opcode, byte[] payload) throws IOException {
        out.write(0x80 | opcode);
        if (payload.length <= 125) {
            out.write(payload.length);
        } else {
            out.write(126);
            out.write((payload.length >> 8) & 0xFF);
            out.write(payload.length & 0xFF);
        }
        out.write(payload);
        out.flush();
    }

    private String readLineAscii(InputStream in) throws IOException {
        ByteArrayOutputStream buf = new ByteArrayOutputStream();
        int b;
        while ((b = in.read()) != -1) {
            if (b == '\n') break;
            if (b != '\r') buf.write(b);
        }
        if (b == -1 && buf.size() == 0) return null;
        return buf.toString("UTF-8");
    }

    private byte[] readExactBytes(InputStream in, int length) throws IOException {
        byte[] data = new byte[length];
        int offset = 0;
        while (offset < length) {
            int read = in.read(data, offset, length - offset);
            if (read == -1) throw new EOFException("Unexpected end of stream");
            offset += read;
        }
        return data;
    }

    private void writeHttpResponse(OutputStream out, int status, String contentType, String body) throws IOException {
        byte[] bytes = body.getBytes(StandardCharsets.UTF_8);
        String statusText = status == 200 ? "OK" : (status == 204 ? "No Content" : (status == 504 ? "Gateway Timeout" : "Error"));
        String headers = "HTTP/1.1 " + status + " " + statusText + "\r\n"
                + "Content-Type: " + contentType + "; charset=utf-8\r\n"
                + "Content-Length: " + bytes.length + "\r\n"
                + "Access-Control-Allow-Origin: *\r\n"
                + "Access-Control-Allow-Methods: GET, POST, OPTIONS\r\n"
                + "Access-Control-Allow-Headers: Content-Type, Accept\r\n"
                + "Connection: close\r\n\r\n";
        out.write(headers.getBytes(StandardCharsets.UTF_8));
        if (bytes.length > 0) out.write(bytes);
        out.flush();
    }
}
