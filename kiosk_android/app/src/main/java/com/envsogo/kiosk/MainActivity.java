package com.envsogo.kiosk;

import android.Manifest;
import android.annotation.SuppressLint;
import android.content.Context;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.net.wifi.WifiInfo;
import android.net.wifi.WifiManager;
import android.os.Bundle;
import android.os.PowerManager;
import android.view.View;
import android.view.WindowManager;
import android.webkit.JavascriptInterface;
import android.webkit.PermissionRequest;
import android.webkit.WebChromeClient;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import org.json.JSONObject;

import java.net.Inet4Address;
import java.net.InetAddress;
import java.net.NetworkInterface;
import java.util.Collections;
import java.util.Locale;

public class MainActivity extends AppCompatActivity {
    private static final String PREFS_NAME = "envsogo_kiosk_prefs";
    private static final int REQ_CAMERA = 2001;

    private WebView webView;
    private KioskLanServer lanServer;
    private PowerManager.WakeLock wakeLock;
    private WifiManager.WifiLock wifiLock;

    @SuppressLint({"SetJavaScriptEnabled", "AddJavascriptInterface"})
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
        enableImmersiveFullscreen();
        acquireSystemLocks();
        requestCameraPermissionIfNeeded();

        webView = new WebView(this);
        setContentView(webView);

        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setAllowFileAccess(true);
        settings.setMediaPlaybackRequiresUserGesture(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_ALWAYS_ALLOW);
        settings.setUseWideViewPort(true);
        settings.setLoadWithOverviewMode(true);

        webView.setWebViewClient(new WebViewClient());
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(final PermissionRequest request) {
                runOnUiThread(() -> request.grant(request.getResources()));
            }
        });

        webView.addJavascriptInterface(new KioskJsBridge(), "AndroidKiosk");
        loadInitialScreen();
    }

    private void loadInitialScreen() {
        SharedPreferences prefs = getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE);
        String serverUrl = prefs.getString("server_url", "");
        if (serverUrl.isEmpty()) {
            webView.loadUrl("file:///android_asset/setup.html");
            return;
        }
        String kioskId = prefs.getString("kiosk_id", "KIOSK-001");
        String role = prefs.getString("role", "master");
        int slotId = prefs.getInt("slot_id", 1);
        String masterIp = prefs.getString("master_ip", "192.168.1.100");
        int masterPort = prefs.getInt("master_port", 8765);

        String targetUrl = Uri.parse(serverUrl).buildUpon()
                .appendQueryParameter("kiosk_id", kioskId)
                .appendQueryParameter("role", role)
                .appendQueryParameter("slot", String.valueOf(slotId))
                .appendQueryParameter("master_ip", masterIp)
                .appendQueryParameter("master_port", String.valueOf(masterPort))
                .build()
                .toString();

        webView.loadUrl(targetUrl);
    }

    private void requestCameraPermissionIfNeeded() {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.CAMERA) != PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.CAMERA}, REQ_CAMERA);
        }
    }

    private void enableImmersiveFullscreen() {
        getWindow().getDecorView().setSystemUiVisibility(
                View.SYSTEM_UI_FLAG_IMMERSIVE_STICKY
                        | View.SYSTEM_UI_FLAG_FULLSCREEN
                        | View.SYSTEM_UI_FLAG_HIDE_NAVIGATION
                        | View.SYSTEM_UI_FLAG_LAYOUT_STABLE
                        | View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION
                        | View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN
        );
    }

    private void acquireSystemLocks() {
        try {
            PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
            if (pm != null) {
                wakeLock = pm.newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "EnvsogoKiosk::WakeLock");
                wakeLock.acquire();
            }
            WifiManager wm = (WifiManager) getApplicationContext().getSystemService(Context.WIFI_SERVICE);
            if (wm != null) {
                wifiLock = wm.createWifiLock(WifiManager.WIFI_MODE_FULL_HIGH_PERF, "EnvsogoKiosk::WifiLock");
                wifiLock.acquire();
            }
        } catch (Exception ignored) {}
    }

    private String resolveWifiIpv4() {
        try {
            WifiManager wm = (WifiManager) getApplicationContext().getSystemService(Context.WIFI_SERVICE);
            if (wm != null) {
                WifiInfo info = wm.getConnectionInfo();
                int ipInt = info.getIpAddress();
                if (ipInt != 0) {
                    return String.format(Locale.US, "%d.%d.%d.%d",
                            (ipInt & 0xff), (ipInt >> 8 & 0xff),
                            (ipInt >> 16 & 0xff), (ipInt >> 24 & 0xff));
                }
            }
            for (NetworkInterface intf : Collections.list(NetworkInterface.getNetworkInterfaces())) {
                for (InetAddress addr : Collections.list(intf.getInetAddresses())) {
                    if (!addr.isLoopbackAddress() && addr instanceof Inet4Address) {
                        return addr.getHostAddress();
                    }
                }
            }
        } catch (Exception ignored) {}
        return "0.0.0.0";
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        if (lanServer != null) lanServer.stop();
        if (wakeLock != null && wakeLock.isHeld()) wakeLock.release();
        if (wifiLock != null && wifiLock.isHeld()) wifiLock.release();
    }

    private class KioskJsBridge {
        @JavascriptInterface
        public void setBrightness(int percent) {
            runOnUiThread(() -> {
                float val = Math.max(0.05f, Math.min(1.0f, percent / 100.0f));
                WindowManager.LayoutParams lp = getWindow().getAttributes();
                lp.screenBrightness = val;
                getWindow().setAttributes(lp);
            });
        }

        @JavascriptInterface
        public String getLocalIpAddress() {
            return resolveWifiIpv4();
        }

        @JavascriptInterface
        public String getSavedConfig() {
            SharedPreferences prefs = getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE);
            try {
                JSONObject obj = new JSONObject();
                obj.put("server_url", prefs.getString("server_url", ""));
                obj.put("kiosk_id", prefs.getString("kiosk_id", "KIOSK-001"));
                obj.put("role", prefs.getString("role", "master"));
                obj.put("slot_id", prefs.getInt("slot_id", 1));
                obj.put("master_ip", prefs.getString("master_ip", "192.168.1.100"));
                obj.put("master_port", prefs.getInt("master_port", 8765));
                return obj.toString();
            } catch (Exception e) {
                return "{}";
            }
        }

        @JavascriptInterface
        public void saveAndLaunchKiosk(String serverUrl, String kioskId, String role, int slotId, String masterIp, int masterPort) {
            SharedPreferences prefs = getSharedPreferences(PREFS_NAME, Context.MODE_PRIVATE);
            prefs.edit()
                    .putString("server_url", serverUrl)
                    .putString("kiosk_id", kioskId)
                    .putString("role", role)
                    .putInt("slot_id", slotId)
                    .putString("master_ip", masterIp)
                    .putInt("master_port", masterPort)
                    .apply();
            runOnUiThread(() -> loadInitialScreen());
        }

        @JavascriptInterface
        public void openSetupScreen() {
            runOnUiThread(() -> webView.loadUrl("file:///android_asset/setup.html"));
        }

        @JavascriptInterface
        public String startLanServer(int port) {
            try {
                if (lanServer != null && lanServer.isRunning()) {
                    return "{\"ok\":true,\"ip\":\"" + resolveWifiIpv4() + "\",\"port\":" + port + "}";
                }
                lanServer = new KioskLanServer(port, new KioskLanServer.Listener() {
                    @Override
                    public void onClassifyRequest(String requestJson) {
                        String quoted = JSONObject.quote(requestJson);
                        runOnUiThread(() -> webView.evaluateJavascript(
                                "window.KioskMasterBridge && window.KioskMasterBridge.onClassifyRequest(" + quoted + ");",
                                null
                        ));
                    }

                    @Override
                    public void onTerminalStatus(String statusJson) {
                        String quoted = JSONObject.quote(statusJson);
                        runOnUiThread(() -> webView.evaluateJavascript(
                                "window.KioskMasterBridge && window.KioskMasterBridge.onTerminalStatus(" + quoted + ");",
                                null
                        ));
                    }
                });
                lanServer.start();
                return "{\"ok\":true,\"ip\":\"" + resolveWifiIpv4() + "\",\"port\":" + port + "}";
            } catch (Exception e) {
                return "{\"ok\":false,\"error\":" + JSONObject.quote(e.getMessage()) + "}";
            }
        }

        @JavascriptInterface
        public void resolveClassifyResult(String requestId, String resultJson) {
            if (lanServer != null) {
                lanServer.resolveClassifyResult(requestId, resultJson);
            }
        }
    }
}
