/**
 * ============================================================================
 * โปรแกรมควบคุมตู้รับซื้อขวดอัตโนมัติ (NodeMCU ESP8266)
 * ตาม Flow ในเอกสาร NodeMcu ES.pdf
 * ============================================================================
 * ไลบรารีที่ต้องติดตั้งใน Arduino IDE (Library Manager):
 * 1. WebSockets by Markus Sattler (ค้นหาคำว่า "WebSockets" by Markus Sattler)
 * 2. ArduinoJson by Benoit Blanchon (เวอร์ชัน 6.x หรือ 7.x)
 * 3. WiFiManager by tzapu (ถ้าต้องการตั้งค่า Wi-Fi บ้านผ่านหน้าเว็บ Portal)
 *
 * การแก้ปัญหาเชื่อมต่อ WebSocket กับ Smartphone โดยไม่ต้อง Fix IP Address (ติดตั้งหลายพื้นที่):
 * - รองรับการทำงานแบบ Dual Mode (AP + STA) + mDNS:
 *   1) โหมด SoftAP (แนะนำสำหรับตู้ Kiosk): NodeMCU ปล่อย Wi-Fi ชื่อ "Kiosk_Bottle_AP"
 *      มี IP คงที่เสมอคือ 192.168.4.1 (ทุกพื้นที่ใช้ ws://192.168.4.1:81 เหมือนกันทั้งหมด)
 *      ในขณะที่ Smartphone ใช้เน็ต 4G/5G ของซิมในการคุยกับ Server Laravel ได้พร้อมกัน
 *   2) โหมด mDNS (kiosk.local): หากเชื่อมต่อ Wi-Fi เราเตอร์ในพื้นที่ สามารถเรียกผ่าน
 *      ws://kiosk.local:81 ได้โดยไม่ต้องรู้ว่าเราเตอร์แจก IP อะไร
 * ============================================================================
 */

#include <ESP8266WiFi.h>
#include <ESP8266mDNS.h>
#include <WebSocketsServer.h>
#include <Servo.h>
#include <ArduinoJson.h>

// ============================================================================
// 1. ตั้งค่า Wi-Fi (SoftAP + Station) เพื่อไม่ต้องแก้โค้ดเวลาไปติดตั้งหลายพื้นที่
// ============================================================================
const char* AP_SSID = "Kiosk_Bottle_AP";
const char* AP_PASS = "12345678";
const char* MDNS_HOSTNAME = "kiosk"; // เรียกผ่าน ws://kiosk.local:81 ได้

// ============================================================================
// 2. กำหนดขา Pin อุปกรณ์ต่างๆ บนบอร์ด NodeMCU ESP8266
// ============================================================================
#define PIN_SERVO_TOP      D1  // GPIO5  : Servo ฝาด้านบน (เปิด 0° -> 60°, ปิด 60° -> 0°)
#define PIN_SERVO_BOTTOM   D2  // GPIO4  : Servo ช่องหย่อนขวดด้านล่าง (เปิด 0° -> 70°, ปิด 70° -> 0°)
#define PIN_ULTRA_TRIG     D5  // GPIO14 : Ultrasonic Sensor วัดระยะขวด (Trig)
#define PIN_ULTRA_ECHO     D6  // GPIO12 : Ultrasonic Sensor วัดระยะขวด (Echo)
#define PIN_RELAY_LED      D7  // GPIO13 : Relay เปิด/ปิด ไฟ LED ส่องสว่างช่องถ่ายรูป
#define PIN_RELAY_CHARGER  D8  // GPIO15 : Relay เปิด/ปิด ไฟชาร์จแบตเตอรี่มือถือ (<20% เปิด, >=90% ปิด)
#define PIN_BIN_FULL_IR    D3  // GPIO0  : เซนเซอร์ตรวจถังเก็บขวดเต็ม (LOW = ถังเต็ม, HIGH = ปกติ)

// ตั้งค่า逻辑 Relay (โมดูล Relay ทั่วไปทำงานที่ LOW หรือ HIGH ปรับตามฮาร์ดแวร์จริง)
#define RELAY_ON   HIGH
#define RELAY_OFF  LOW

// ระยะตรวจจับวัตถุในช่องหย่อนขวด (< 13 cm ตาม Flow PDF)
const float DETECT_DISTANCE_CM = 13.0;

// ============================================================================
// 3. ตัวแปรสถานะของระบบ
// ============================================================================
WebSocketsServer webSocket = WebSocketsServer(81); // WebSocket Port 81
Servo servoTop;
Servo servoBottom;

int currentTopAngle = 0;
int currentBottomAngle = 0;
bool isUltrasonicActive = false;
bool isLowPowerMode = true;
unsigned long lastUltrasonicCheckMs = 0;
const unsigned long ULTRASONIC_INTERVAL_MS = 200; // วัดระยะทุก 200 ms

// ============================================================================
// ฟังก์ชันอ่านระยะทางจาก Ultrasonic Sensor (หน่วยเป็น cm)
// ============================================================================
float readUltrasonicDistanceCm() {
  digitalWrite(PIN_ULTRA_TRIG, LOW);
  delayMicroseconds(2);
  digitalWrite(PIN_ULTRA_TRIG, HIGH);
  delayMicroseconds(10);
  digitalWrite(PIN_ULTRA_TRIG, LOW);

  // Timeout 25,000 us (~4 เมตร)
  long duration = pulseIn(PIN_ULTRA_ECHO, HIGH, 25000);
  if (duration == 0) {
    return 999.0; // ไม่พบวัตถุในระยะ
  }
  float distanceCm = duration * 0.0343 / 2.0;
  return distanceCm;
}

// ตรวจสอบว่าถังขวดเต็มหรือไม่
bool isBinFull() {
  return digitalRead(PIN_BIN_FULL_IR) == LOW;
}

// ตรวจสอบว่า Servo อยู่ที่องศาเริ่มต้น (0 องศา) หรือไม่
bool isServoAtHome() {
  return (currentTopAngle == 0 && currentBottomAngle == 0);
}

// ============================================================================
// ฟังก์ชันส่งสถานะของ NodeMCU กลับไปยัง Smartphone ผ่าน WebSocket
// ============================================================================
void broadcastSensorStatus(const char* eventName, float distanceCm = -1.0) {
  StaticJsonDocument<256> doc;
  doc["event"] = eventName;
  doc["bin_full"] = isBinFull();
  doc["servo_home"] = isServoAtHome();
  doc["top_servo"] = currentTopAngle;
  doc["bottom_servo"] = currentBottomAngle;
  doc["ultrasonic_active"] = isUltrasonicActive;
  if (distanceCm >= 0) {
    doc["distance_cm"] = distanceCm;
  }

  String output;
  serializeJson(doc, output);
  webSocket.broadcastTXT(output);
  Serial.println("[WS TX] " + output);
}

// ============================================================================
// ขั้นตอนการทำงานตาม Flow ใน NodeMcu ES.pdf
// ============================================================================

/**
 * 1. เริ่มรอบใช้งานเมื่อพบว่าเป็นสมาชิก (START_SESSION):
 *    - ให้ Servo เปิดฝาด้านบน เปลี่ยนจาก 0 องศา ไป 60 องศา
 *    - สั่ง Relay เปิดไฟ LED
 *    - สั่ง Ultrasonic Sensor วัดระยะทำงาน
 *    - ส่ง WebSocket message บอก Smartphone ว่า NodeMCU พร้อมทำงาน (NODEMCU_READY)
 */
void startBottleSession() {
  isLowPowerMode = false;

  // เปิดฝาด้านบน 0 -> 60 องศา
  currentTopAngle = 60;
  servoTop.write(currentTopAngle);

  // নিশ্চিতว่าช่องด้านล่างปิดอยู่ที่ 0 องศา
  currentBottomAngle = 0;
  servoBottom.write(currentBottomAngle);

  // สั่ง Relay เปิดไฟ LED
  digitalWrite(PIN_RELAY_LED, RELAY_ON);

  // เปิดการทำงานของ Ultrasonic Sensor
  isUltrasonicActive = true;

  delay(300); // รอให้ Servo หมุนถึง 60 องศาเรียบร้อย
  broadcastSensorStatus("NODEMCU_READY");
}

/**
 * 2. เมื่อ Ultrasonic วัดระยะได้น้อยกว่า 13 cm:
 *    - ให้ Servo ปิดฝาด้านบน เปลี่ยนจาก 60 องศา ไป 0 องศา
 *    - หยุดวัดระยะชั่วคราวระหว่างรอ AI ประมวลผล
 *    - ส่ง WebSocket message บอก Smartphone ว่าพบวัตถุ (OBJECT_DETECTED) เพื่อให้กล้องถ่ายรูป
 */
void onBottleDetectedByUltrasonic(float distanceCm) {
  isUltrasonicActive = false;

  // ปิดฝาด้านบนจาก 60 องศา ไป 0 องศา
  currentTopAngle = 0;
  servoTop.write(currentTopAngle);
  delay(300);

  // แจ้ง Smartphone ให้ถ่ายรูปและรัน AI
  broadcastSensorStatus("OBJECT_DETECTED", distanceCm);
}

/**
 * 3. เมื่อ Smartphone ประมวลผล AI และคำนวณราคา/คะแนนเรียบร้อย (PROCESS_DONE):
 *    - สั่ง Servo เปิดช่องหย่อนขวดด้านล่าง จาก 0 องศา เป็น 70 องศา delay 300 ms
 *    - สั่ง Servo ปิดช่องหย่อนขวดด้านล่าง จาก 70 องศา เป็น 0 องศา delay 300 ms
 *    - สั่งให้ Servo เปิดฝาด้านบน (0 -> 60 องศา) เพื่อรอขวดถัดไป
 *    - สั่ง Ultrasonic Sensor วัดระยะทำงาน
 *    - แจ้ง Smartphone ว่าพร้อมรับขวดถัดไป (NEXT_BOTTLE_READY)
 */
void onAiProcessCompleted() {
  // เปิดช่องหย่อนขวดด้านล่าง 0 -> 70 องศา (delay 300 ms)
  currentBottomAngle = 70;
  servoBottom.write(currentBottomAngle);
  delay(300);

  // ปิดช่องหย่อนขวดด้านล่าง 70 -> 0 องศา (delay 300 ms)
  currentBottomAngle = 0;
  servoBottom.write(currentBottomAngle);
  delay(300);

  // เปิดฝาด้านบน (0 -> 60 องศา) และสั่ง Ultrasonic วัดระยะทำงานสำหรับขวดถัดไป
  currentTopAngle = 60;
  servoTop.write(currentTopAngle);
  delay(300);

  isUltrasonicActive = true;
  broadcastSensorStatus("NEXT_BOTTLE_READY");
}

/**
 * 4. เมื่อจบการทำงาน (END_SESSION):
 *    - สั่งปิดการทำงานของ Sensor ทุกตัวให้กลับไปยังจุดเริ่มต้น (Servo บน 0°, ล่าง 0°, ปิดไฟ LED)
 *    - ESP8266 เข้าสู่โหมดประหยัดพลังงาน รอคำสั่งการใช้งานถัดไป
 */
void endSessionAndEnterLowPower() {
  isUltrasonicActive = false;

  // คืนค่า Servo ทุกตัวกลับสู่จุดเริ่มต้น 0 องศา
  currentTopAngle = 0;
  currentBottomAngle = 0;
  servoTop.write(0);
  servoBottom.write(0);

  // ปิดไฟ LED ส่องสว่าง
  digitalWrite(PIN_RELAY_LED, RELAY_OFF);

  isLowPowerMode = true;
  broadcastSensorStatus("SLEEP_ACK");

  // เปิด Modem Light Sleep ของ ESP8266 เพื่อประหยัดพลังงานระหว่างรอคำสั่งถัดไป
  wifi_set_sleep_type(LIGHT_SLEEP_T);
}

// ============================================================================
// WebSocket Event Handler (รับคำสั่งจาก Smartphone)
// ============================================================================
void onWebSocketEvent(uint8_t num, WStype_t type, uint8_t * payload, size_t length) {
  switch (type) {
    case WStype_DISCONNECTED:
      Serial.printf("[WS] Client #%u Disconnected\n", num);
      break;

    case WStype_CONNECTED: {
      IPAddress ip = webSocket.remoteIP(num);
      Serial.printf("[WS] Client #%u Connected from %d.%d.%d.%d\n", num, ip[0], ip[1], ip[2], ip[3]);
      broadcastSensorStatus("SENSOR_STATUS");
      break;
    }

    case WStype_TEXT: {
      String msg = String((char*)payload);
      Serial.println("[WS RX] " + msg);

      StaticJsonDocument<256> doc;
      DeserializationError err = deserializeJson(doc, msg);
      String cmd = "";

      if (!err && doc.containsKey("cmd")) {
        cmd = doc["cmd"].as<String>();
      } else {
        cmd = msg;
        cmd.trim();
      }

      if (cmd == "GET_STATUS") {
        broadcastSensorStatus("SENSOR_STATUS");
      }
      else if (cmd == "START_SESSION") {
        startBottleSession();
      }
      else if (cmd == "PROCESS_DONE") {
        onAiProcessCompleted();
      }
      else if (cmd == "END_SESSION") {
        endSessionAndEnterLowPower();
      }
      else if (cmd == "RESET_HOME") {
        currentTopAngle = 0;
        currentBottomAngle = 0;
        servoTop.write(0);
        servoBottom.write(0);
        broadcastSensorStatus("SENSOR_STATUS");
      }
      // ควบคุม Relay ชาร์จแบตเตอรี่ Smartphone (< 20% เปิดชาร์จ, >= 90% ปิดชาร์จ)
      else if (cmd == "CHARGE_ON") {
        digitalWrite(PIN_RELAY_CHARGER, RELAY_ON);
        broadcastSensorStatus("CHARGER_ON_ACK");
      }
      else if (cmd == "CHARGE_OFF") {
        digitalWrite(PIN_RELAY_CHARGER, RELAY_OFF);
        broadcastSensorStatus("CHARGER_OFF_ACK");
      }
      break;
    }

    default:
      break;
  }
}

// ============================================================================
// SETUP & LOOP
// ============================================================================
void setup() {
  Serial.begin(115200);
  Serial.println("\n=== Starting Smart Bottle Kiosk NodeMCU ESP8266 ===");

  // ตั้งค่า Pin โหมดต่างๆ
  pinMode(PIN_ULTRA_TRIG, OUTPUT);
  pinMode(PIN_ULTRA_ECHO, INPUT);
  pinMode(PIN_RELAY_LED, OUTPUT);
  pinMode(PIN_RELAY_CHARGER, OUTPUT);
  pinMode(PIN_BIN_FULL_IR, INPUT_PULLUP);

  // ปิด Relay เริ่มต้น
  digitalWrite(PIN_RELAY_LED, RELAY_OFF);
  digitalWrite(PIN_RELAY_CHARGER, RELAY_OFF);

  // ตั้งค่า Servo ให้อยู่ที่องศาเริ่มต้น (0 องศา)
  servoTop.attach(PIN_SERVO_TOP);
  servoBottom.attach(PIN_SERVO_BOTTOM);
  servoTop.write(0);
  servoBottom.write(0);
  currentTopAngle = 0;
  currentBottomAngle = 0;

  // เปิดโหมด SoftAP (IP คงที่ 192.168.4.1 ไม่ว่าจะนำไปติดตั้งพื้นที่ไหน)
  WiFi.mode(WIFI_AP_STA);
  WiFi.softAP(AP_SSID, AP_PASS);
  Serial.print("[WiFi AP] SSID: ");
  Serial.print(AP_SSID);
  Serial.print(" | WebSocket URL: ws://");
  Serial.print(WiFi.softAPIP());
  Serial.println(":81");

  // เปิด mDNS เพื่อให้เรียกผ่าน ws://kiosk.local:81 ได้ด้วย
  if (MDNS.begin(MDNS_HOSTNAME)) {
    MDNS.addService("ws", "tcp", 81);
    Serial.println("[mDNS] Started: ws://kiosk.local:81");
  }

  // เริ่มต้น WebSocket Server ที่พอร์ต 81
  webSocket.begin();
  webSocket.onEvent(onWebSocketEvent);
  Serial.println("[WebSocket] Server started on port 81");
}

void loop() {
  webSocket.loop();
  MDNS.update();

  // หากอยู่ในรอบรอหย่อนขวด ให้วัดระยะด้วย Ultrasonic Sensor ทุก 200ms
  if (isUltrasonicActive) {
    unsigned long now = millis();
    if (now - lastUltrasonicCheckMs >= ULTRASONIC_INTERVAL_MS) {
      lastUltrasonicCheckMs = now;
      float distCm = readUltrasonicDistanceCm();

      // เมื่อ Ultrasonic วัดระยะได้น้อยกว่า 13 cm (User ทำการหย่อนขวด)
      if (distCm > 0.5 && distCm < DETECT_DISTANCE_CM) {
        Serial.printf("[Ultrasonic] Object detected at %.1f cm (< 13 cm)\n", distCm);
        onBottleDetectedByUltrasonic(distCm);
      }
    }
  }
}
