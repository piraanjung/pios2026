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
#include <WiFiManager.h>       // ติดตั้งจาก Library Manager: "WiFiManager" by tzapu
#include <WebSocketsServer.h>
#include <Servo.h>
#include <ArduinoJson.h>

// ============================================================================
// 1. ตั้งค่า Wi-Fi (4G SIM Router โหมด WIFI_STA + Fix Static IP)
//    - ชื่อ Wi-Fi (SSID) แยกตามรหัสตู้ เช่น Envsogo_Kiosk_01, Envsogo_Kiosk_02
//    - Static IP ใช้ 192.168.1.50 เหมือนกันทุกตู้ได้ (เพราะแยกวง LAN ตาม Router แต่ละตู้)
// 1. ตั้งค่า Wi-Fi ด้วย WiFiManager (ไม่ต้องแก้โค้ด .ino เวลาไปติดตั้งหลายพื้นที่)
//    - แฟลชโค้ดชุดเดียวกันลงบอร์ดทุกตัวครั้งเดียวจบ
//    - เมื่อเปิดเครื่องครั้งแรก หรือเปลี่ยน 4G Router/Hotspot ใหม่:
//      บอร์ดจะปล่อย Wi-Fi ชื่อ "Kiosk_WiFi_Setup" (รหัส 12345678)
//      เอามือถือเกาะแล้วเลือก Wi-Fi ของ Router/Hotspot หน้างาน กด Save -> จำค่าถาวร
// ============================================================================
// ============================================================================
// 0. กำหนดหมายเลขช่องหย่อนขวดประจำบอร์ด (1 = ช่อง Master, 2..5 = ช่อง Terminal)
//    - ช่อง 1: Static IP = 192.168.1.50, mDNS = ws://kiosk.local:81
//    - ช่อง 2: Static IP = 192.168.1.51, mDNS = ws://kiosk-slot2.local:81
//    - ช่อง 3..5: Static IP = 192.168.1.52..54, mDNS = ws://kiosk-slot3..5.local:81
// ============================================================================
#define KIOSK_SLOT_ID 1

const char* ROUTER_SSID   = "Envsogo_Kiosk_01"; // เปลี่ยนเลขท้ายตามตู้ (01, 02, ...)
const char* ROUTER_PASS   = "12345678";
const char* SETUP_AP_SSID = (KIOSK_SLOT_ID == 1) ? "Kiosk_WiFi_Setup"
                          : (KIOSK_SLOT_ID == 2) ? "Kiosk_WiFi_Setup_S2"
                          : (KIOSK_SLOT_ID == 3) ? "Kiosk_WiFi_Setup_S3"
                          : (KIOSK_SLOT_ID == 4) ? "Kiosk_WiFi_Setup_S4"
                                                 : "Kiosk_WiFi_Setup_S5";
const char* SETUP_AP_PASS = "12345678";
const char* MDNS_HOSTNAME = (KIOSK_SLOT_ID == 1) ? "kiosk"
                          : (KIOSK_SLOT_ID == 2) ? "kiosk-slot2"
                          : (KIOSK_SLOT_ID == 3) ? "kiosk-slot3"
                          : (KIOSK_SLOT_ID == 4) ? "kiosk-slot4"
                                                 : "kiosk-slot5";

// กำหนด Static IP ของ ESP8266 ในวง 4G SIM Router (ปรับ Gateway ให้ตรงกับ Router จริง)
// หมายเหตุ: หากทดสอบด้วย Hotspot มือถือ (Android 192.168.43.x / iPhone 172.20.10.x) ให้ตั้งเป็น false เพื่อรับ IP อัตโนมัติ (DHCP)
//           เมื่อนำไปใช้กับ Router จริง (วง 192.168.1.x) ให้เปลี่ยนเป็น true เพื่อให้ IP ช่อง 1..5 เรียง .50..54 อัตโนมัติ
#define USE_STATIC_IP false
IPAddress LOCAL_IP(192, 168, 1, 49 + KIOSK_SLOT_ID);
IPAddress GATEWAY_IP(192, 168, 1, 1);
IPAddress SUBNET_MASK(255, 255, 255, 0);
IPAddress PRIMARY_DNS(8, 8, 8, 8);

// ตั้งค่า Auto-Reconnect / Restart เมื่อสัญญาณหลุด & ประกาศ mDNS ต่อเนื่อง
unsigned long lastWifiCheckMs = 0;
unsigned long lastMdnsAnnounceMs = 0;
unsigned long wifiDisconnectedSinceMs = 0;
const unsigned long WIFI_CHECK_INTERVAL_MS = 10000;   // ตรวจสอบ Wi-Fi ทุก 10 วินาที
const unsigned long MDNS_ANNOUNCE_INTERVAL_MS = 15000;// ประกาศ mDNS (kiosk.local) ทุก 15 วินาที
const unsigned long WIFI_RESTART_TIMEOUT_MS = 180000; // หากหลุดเกิน 3 นาที ให้รีสตาร์ทบอร์ดอัตโนมัติ
bool pendingBinMeasure = false;

// ============================================================================
// 2. กำหนดขา Pin อุปกรณ์ต่างๆ บนบอร์ด NodeMCU ESP8266
// ============================================================================
#define PIN_SERVO_TOP        D1  // GPIO5  : Servo ฝาด้านบน (เปิด 0° -> 60°, ปิด 60° -> 0°)
#define PIN_SERVO_BOTTOM     D2  // GPIO4  : Servo ช่องหย่อนขวดด้านล่าง (เปิด 0° -> 70°, ปิด 70° -> 0°)
#define PIN_ULTRA_TRIG       D5  // GPIO14 : Ultrasonic Sensor วัดระยะขวดในช่องหย่อน (Trig)
#define PIN_ULTRA_ECHO       D6  // GPIO12 : Ultrasonic Sensor วัดระยะขวดในช่องหย่อน (Echo)
#define PIN_RELAY_LED        D7  // GPIO13 : Relay เปิด/ปิด ไฟ LED ส่องสว่างช่องถ่ายรูป
#define PIN_RELAY_CHARGER    D8  // GPIO15 : Relay เปิด/ปิด ไฟชาร์จแบตเตอรี่มือถือ (<20% เปิด, >=90% ปิด)
#define PIN_BIN_ULTRA_TRIG   D3  // GPIO0  : Ultrasonic (Trig) วัดระดับถังเก็บขวดเต็ม (ทำงานเมื่อ Logout กลับหน้าแรก)
#define PIN_BIN_ULTRA_ECHO   D0  // GPIO16 : Ultrasonic (Echo) วัดระดับถังเก็บขวดเต็ม (ใช้ D0 เพราะ Echo เป็น LOW ตอนปกติ)

// ============================================================================
// Limit Switch ตรวจเช็กตำแหน่ง 0° จริงของ Servo (ทางเลือกเสริมด้านฮาร์ดแวร์)
// หมายเหตุ ESP8266: D0-D8 ถูกใช้งานเกือบครบแล้ว และ D4(GPIO2)/D3(GPIO0) เป็นขากำหนดโหมด Boot
// จึงเลือกใช้ขาที่ปลอดภัยและไม่รบกวนการ Boot คือ:
//   - RX (GPIO3)  : Limit Switch ฝาบน (ต่อแบบ NO: ขา COM->GND, ขา NO->RX ใช้ INPUT_PULLUP)
//   - A0 (ADC0)   : Limit Switch ช่องล่าง (ต่อ R 10kΩ Pull-up ไป 3V3 + สวิตช์ NO ลง GND; กดติดเมื่อ < 300)
// ตั้งค่า USE_SERVO_LIMIT_SWITCH เป็น true เมื่อเดินสาย Limit Switch เสร็จแล้ว (หรือปรับผ่าน SET_CONFIG)
// ============================================================================
#define USE_SERVO_LIMIT_SWITCH false
#define PIN_LIMIT_SERVO_TOP    3    // RX (GPIO3) : Active LOW (INPUT_PULLUP)
#define PIN_LIMIT_SERVO_BOTTOM A0   // A0 (ADC0)  : Active LOW (< LIMIT_A0_THRESHOLD)
#define LIMIT_A0_THRESHOLD     300  // ค่า Analog ต่ำกว่า 300 ถือว่า Limit Switch ช่องล่างถูกกด (ถึงจุด 0°)

// ตั้งค่า Logic ของ Relay (สำคัญมาก!)
// - ถ้าใช้บอร์ด Relay ทั่วไปแบบ Active LOW (ไฟติดเมื่อจ่าย LOW) ให้แก้เป็น: RELAY_ON LOW, RELAY_OFF HIGH
// - ถ้าใช้บอร์ด Relay แบบ Active HIGH (ไฟติดเมื่อจ่าย HIGH) ให้ใช้: RELAY_ON HIGH, RELAY_OFF LOW
#define RELAY_ON   HIGH
#define RELAY_OFF  LOW

// โหมดจำลอง Sensor สำหรับทดสอบ Workflow WebSocket บนบอร์ดเปล่า (ยังไม่ต่อ Ultrasonic จริง)
// - true  : อ่าน Ultrasonic จริงก่อน ถ้าไม่พบสัญญาณ (ยังไม่ต่อสาย) จะคืนค่าจำลองเพื่อไม่ให้หน้า Login ล็อก
//           และเมื่อต่อ Sensor จริงเมื่อไร ระบบจะสลับไปใช้ค่าจริงอัตโนมัติ!
// - false : ใช้งานจริงหน้างาน (ถ้าไม่พบ Ultrasonic ถัง จะแจ้งขัดข้องและล็อกหน้า Login ทันที)
#define SIMULATE_MISSING_SENSORS true

// ระยะตรวจจับวัตถุในช่องหย่อนขวด (ค่าเริ่มต้น < 13 cm สามารถปรับออนไลน์ผ่าน SET_CONFIG ได้)
float DETECT_DISTANCE_CM    = 13.0;
// ระยะ Ultrasonic วัดความจุถังเก็บขวด (สามารถปรับออนไลน์ผ่าน SET_CONFIG ได้)
float BIN_EMPTY_DISTANCE_CM = 170.0; // ระยะจากเซ็นเซอร์ถึงก้นถังเมื่อถังว่าง
float BIN_FULL_DISTANCE_CM  = 15.0; // ถ้าระยะ <= 15 cm ถือว่าถังเต็ม (100%)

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
bool isLedOn = false;
unsigned long lastUltrasonicCheckMs = 0;
const unsigned long ULTRASONIC_INTERVAL_MS = 200; // วัดระยะช่องหย่อนขวดทุก 200 ms

// สถานะและค่าจาก Ultrasonic ตัววัดถังเก็บขวดเต็ม (วัดเมื่อ Logout/Standby)
float lastBinDistanceCm = -1.0;
int lastBinFillPercent = 0;
bool lastBinFull = false;
bool binSensorOk = true;
bool chuteSensorOk = true;
float lastChuteDistanceCm = -1.0;
bool simulateMissingSensors = SIMULATE_MISSING_SENSORS;
bool binSensorSimulated = false;
bool chuteSensorSimulated = false;
bool useServoLimitSwitch = USE_SERVO_LIMIT_SWITCH;
bool lastReportedTopLimit = true;
bool lastReportedBottomLimit = true;
unsigned long lastLimitCheckMs = 0;
const unsigned long LIMIT_CHECK_INTERVAL_MS = 150;

// หน่วงเวลาและติดตามสถานะการเปิดช่องล่างปล่อยขวด (0° -> 70° -> รอขวดตกลง -> 0°) แบบ Non-blocking
unsigned long BOTTOM_DROP_WAIT_MS = 1500;             // เปิดช่องล่างค้างไว้อย่างน้อย 1.5 วินาที ให้ขวดตกลงถังก่อนปิด (ปรับผ่าน SET_CONFIG ได้)
const unsigned long BOTTOM_DROP_EXTRA_MAX_MS = 1500;  // หาก Ultrasonic ยังเห็นขวดค้างอยู่ ให้รอเพิ่มได้สูงสุดอีก 1.5 วินาที
const unsigned long SERVO_CLOSE_SETTLE_MS = 450;      // หน่วงรอให้ Servo ล่างหมุนปิดกลับถึง 0° ก่อนเปิดฝาบน
const unsigned long JAM_CHECK_INTERVAL_MS = 500;      // ช่วงตรวจซ้ำระหว่างเกิดขวดติดค้าง
enum BottomDropState {
  DROP_IDLE,
  DROP_HOLDING_OPEN,
  DROP_CLEAR_SETTLE,
  DROP_CLOSING_WAIT,
  DROP_JAMMED
};
BottomDropState bottomDropState = DROP_IDLE;
unsigned long bottomDropStageStartedMs = 0;
unsigned long lastDropUltrasonicPollMs = 0;
bool chuteJammed = false;
int jamClearConfirmCount = 0;

// ============================================================================
// ฟังก์ชันอ่านระยะทางจาก Ultrasonic Sensor (หน่วยเป็น cm)
// ============================================================================
float readUltrasonicCm(uint8_t trigPin, uint8_t echoPin, bool &okFlag) {
  digitalWrite(trigPin, LOW);
  delayMicroseconds(2);
  digitalWrite(trigPin, HIGH);
  delayMicroseconds(10);
  digitalWrite(trigPin, LOW);

  // Timeout 25,000 us (~4 เมตร)
  long duration = pulseIn(echoPin, HIGH, 25000);
  if (duration == 0) {
    okFlag = false;
    return 999.0; // ไม่พบสัญญาณ Echo (สายหลุด/ไม่มีวัตถุในระยะไกลเกิน)
  }
  float distanceCm = duration * 0.0343 / 2.0;
  okFlag = (distanceCm > 0.3 && distanceCm < 400.0);
  return distanceCm;
}

float readUltrasonicDistanceCm() {
  bool ok = false;
  float d = readUltrasonicCm(PIN_ULTRA_TRIG, PIN_ULTRA_ECHO, ok);
  if (ok) {
    chuteSensorOk = true;
    chuteSensorSimulated = false;
    lastChuteDistanceCm = d;
    return d;
  }
  if (simulateMissingSensors) {
    chuteSensorOk = true;
    chuteSensorSimulated = true;
    lastChuteDistanceCm = 28.5;
    return 999.0; // คืน 999 เพื่อไม่ให้ทริกเกอร์พบวัตถุ (< 13 cm) เองระหว่างจำลอง
  }
  chuteSensorOk = false;
  chuteSensorSimulated = false;
  lastChuteDistanceCm = -1.0;
  return d;
}

// ตรวจสอบการทำงานและระยะปัจจุบันของ Ultrasonic ช่องหย่อนขวด (D5/D6)
bool measureChuteUltrasonicHealth() {
  float validSamples[2];
  int validCount = 0;

  for (int i = 0; i < 2; i++) {
    bool sampleOk = false;
    float d = readUltrasonicCm(PIN_ULTRA_TRIG, PIN_ULTRA_ECHO, sampleOk);
    if (sampleOk) {
      validSamples[validCount++] = d;
    }
    delay(30);
  }

  if (validCount == 0) {
    if (simulateMissingSensors) {
      chuteSensorOk = true;
      chuteSensorSimulated = true;
      lastChuteDistanceCm = 28.5;
      Serial.println("[ChuteUltrasonic] SIMULATED (28.5 cm) - ไม่พบ Sensor จริง (D5/D6)");
      return true;
    }
    chuteSensorOk = false;
    chuteSensorSimulated = false;
    lastChuteDistanceCm = -1.0;
    Serial.println("[ChuteUltrasonic] ERROR: ไม่ได้รับสัญญาณจาก Ultrasonic ช่องหย่อนขวด (D5/D6)");
    return false;
  }

  chuteSensorOk = true;
  chuteSensorSimulated = false;
  lastChuteDistanceCm = (validCount == 2) ? ((validSamples[0] + validSamples[1]) / 2.0) : validSamples[0];
  Serial.printf("[ChuteUltrasonic] Distance: %.1f cm | OK: YES\n", lastChuteDistanceCm);
  return true;
}

// วัดระดับขวดในถังเก็บด้วย Ultrasonic (ใช้เฉลี่ย 3 ครั้ง เมื่อมีการ Logout กลับหน้าแรก)
bool measureBinLevelWithUltrasonic() {
  float validSamples[3];
  int validCount = 0;

  for (int i = 0; i < 3; i++) {
    bool sampleOk = false;
    float d = readUltrasonicCm(PIN_BIN_ULTRA_TRIG, PIN_BIN_ULTRA_ECHO, sampleOk);
    if (sampleOk) {
      validSamples[validCount++] = d;
    }
    delay(40);
  }

  if (validCount == 0) {
    if (simulateMissingSensors) {
      binSensorOk = true;
      binSensorSimulated = true;
      lastBinDistanceCm = 62.0;
      lastBinFillPercent = 15;
      lastBinFull = false;
      Serial.println("[BinUltrasonic] SIMULATED (62.0 cm / 15%) - ไม่พบ Sensor จริง (D3/D0)");
      return false;
    }
    binSensorOk = false;
    binSensorSimulated = false;
    lastBinDistanceCm = -1.0;
    lastBinFull = false;
    Serial.println("[BinUltrasonic] ERROR: ไม่ได้รับสัญญาณจาก Ultrasonic วัดถังขวดเต็ม (D3/D0)");
    return false;
  }

  // ใช้ค่ากลาง (Median) เพื่อลดค่าเพี้ยน
  if (validCount == 3) {
    if (validSamples[0] > validSamples[1]) { float t = validSamples[0]; validSamples[0] = validSamples[1]; validSamples[1] = t; }
    if (validSamples[1] > validSamples[2]) { float t = validSamples[1]; validSamples[1] = validSamples[2]; validSamples[2] = t; }
    if (validSamples[0] > validSamples[1]) { float t = validSamples[0]; validSamples[0] = validSamples[1]; validSamples[1] = t; }
    lastBinDistanceCm = validSamples[1];
  } else {
    lastBinDistanceCm = validSamples[0];
  }

  binSensorOk = true;
  binSensorSimulated = false;
  float span = BIN_EMPTY_DISTANCE_CM - BIN_FULL_DISTANCE_CM;
  float pct = (span > 1.0) ? ((BIN_EMPTY_DISTANCE_CM - lastBinDistanceCm) / span) * 100.0 : 0.0;
  if (pct < 0.0) pct = 0.0;
  if (pct > 100.0) pct = 100.0;
  lastBinFillPercent = (int)round(pct);
  lastBinFull = (lastBinDistanceCm <= BIN_FULL_DISTANCE_CM);

  Serial.printf("[BinUltrasonic] Distance: %.1f cm | Fill: %d%% | Full: %s\n",
                lastBinDistanceCm, lastBinFillPercent, lastBinFull ? "YES" : "NO");
  return lastBinFull;
}

// ตรวจสอบว่าถังขวดเต็มหรือไม่
bool isBinFull() {
  return lastBinFull;
}

// ตั้งค่า Relay ไฟ LED ช่องถ่ายรูป (เริ่มต้นระบบต้องปิดไว้เสมอ)
void setLedRelay(bool on) {
  isLedOn = on;
  digitalWrite(PIN_RELAY_LED, on ? RELAY_ON : RELAY_OFF);
  Serial.printf("[Relay LED] %s (pin level=%d)\n", on ? "ON" : "OFF", on ? RELAY_ON : RELAY_OFF);
}

// ตั้งค่าขา Limit Switch (เรียกตอนบูตหรือเมื่อเปิดใช้งานผ่าน SET_CONFIG)
void configureLimitSwitchPins() {
  if (useServoLimitSwitch) {
    // ปลดขา RX (GPIO3) จาก Serial RX เพื่อให้ใช้อ่าน Limit Switch ได้ โดยยังคงพิมพ์ Serial Monitor ทาง TX ได้ปกติ
    Serial.flush();
    Serial.begin(115200, SERIAL_8N1, SERIAL_TX_ONLY);
    pinMode(PIN_LIMIT_SERVO_TOP, INPUT_PULLUP);
  }
}

// อ่านสถานะ Limit Switch ฝาบน (true = ถึงจุดปิดสนิท 0°; หากปิดโหมด Limit Switch จะคืน true)
bool isTopLimitAtHome() {
  if (!useServoLimitSwitch) return true;
  return (digitalRead(PIN_LIMIT_SERVO_TOP) == LOW);
}

// อ่านสถานะ Limit Switch ช่องปล่อยขวดด้านล่าง (true = ถึงจุดปิดสนิท 0°; หากปิดโหมด Limit Switch จะคืน true)
bool isBottomLimitAtHome() {
  if (!useServoLimitSwitch) return true;
  return (analogRead(PIN_LIMIT_SERVO_BOTTOM) < LIMIT_A0_THRESHOLD);
}

// ตรวจสอบว่า Servo อยู่ที่องศาเริ่มต้น (0 องศา) หรือไม่
// - ถ้าเปิดใช้ Limit Switch: ต้องทั้งสั่ง 0° และสวิตช์ยืนยันว่าปิดสนิทจริงทั้ง 2 ตัว
// - ถ้ายังไม่ติด Limit Switch (Open-loop): อิงจากค่ามุมล่าสุดที่สั่งงาน
bool isServoAtHome() {
  bool softwareHome = (currentTopAngle == 0 && currentBottomAngle == 0);
  if (!useServoLimitSwitch) {
    return softwareHome;
  }
  return softwareHome && isTopLimitAtHome() && isBottomLimitAtHome();
}

// ============================================================================
// ฟังก์ชันส่งสถานะของ NodeMCU กลับไปยัง Smartphone ผ่าน WebSocket
// ============================================================================
void broadcastSensorStatus(const char* eventName, float distanceCm = -1.0, bool measuredLive = false) {
  StaticJsonDocument<768> doc;
  doc["event"] = eventName;
  doc["slot_id"] = KIOSK_SLOT_ID;
  doc["measured_live"] = measuredLive;
  doc["uptime_ms"] = millis();
  doc["ip"] = WiFi.localIP().toString();
  doc["bin_full"] = isBinFull();
  doc["bin_distance_cm"] = lastBinDistanceCm;
  doc["bin_fill_percent"] = lastBinFillPercent;
  doc["bin_sensor_ok"] = binSensorOk;
  doc["bin_sensor_simulated"] = binSensorSimulated;
  doc["chute_sensor_ok"] = chuteSensorOk;
  doc["chute_sensor_simulated"] = chuteSensorSimulated;
  doc["chute_distance_cm"] = lastChuteDistanceCm;
  doc["chute_jammed"] = chuteJammed;
  doc["simulate_missing_sensors"] = simulateMissingSensors;
  doc["servo_home"] = isServoAtHome();
  doc["led_on"] = isLedOn;
  doc["servo_limit_enabled"] = useServoLimitSwitch;
  doc["servo_feedback_mode"] = useServoLimitSwitch ? "limit_switch" : "open_loop";
  doc["top_limit_triggered"] = isTopLimitAtHome();
  doc["bottom_limit_triggered"] = isBottomLimitAtHome();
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
  wifi_set_sleep_type(NONE_SLEEP_T);
  if (chuteJammed) {
    broadcastSensorStatus("CHUTE_JAMMED", lastChuteDistanceCm, true);
    return;
  }
  if (isBinFull()) {
    broadcastSensorStatus("SENSOR_STATUS", -1.0, true);
    return;
  }
  bottomDropState = DROP_IDLE;
  chuteJammed = false;
  jamClearConfirmCount = 0;
  isLowPowerMode = false;

  // เปิดฝาด้านบน 0 -> 60 องศา
  currentTopAngle = 60;
  servoTop.write(currentTopAngle);

  // ตรวจสอบให้แน่ใจว่าช่องด้านล่างปิดอยู่ที่ 0 องศา
  currentBottomAngle = 0;
  servoBottom.write(currentBottomAngle);

  // สั่ง Relay เปิดไฟ LED เมื่อ User Login เข้าระบบ
  setLedRelay(true);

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

// ตรวจเช็กด้วย Ultrasonic ช่องหย่อน (PIN_ULTRA_TRIG / PIN_ULTRA_ECHO) ว่ายังมีขวด/วัตถุค้างอยู่หรือไม่
bool isChuteBlockedByUltrasonic(float &measuredCm) {
  measuredCm = readUltrasonicDistanceCm();
  // เฉพาะกรณีอ่าน Sensor จริงได้ (ไม่ได้อยู่ในโหมดจำลองไม่มี Sensor) และระยะ < DETECT_DISTANCE_CM
  return (chuteSensorOk && !chuteSensorSimulated && measuredCm > 0.5 && measuredCm < DETECT_DISTANCE_CM);
}

// เข้าสู่โหมดป้องกัน Servo พังเมื่อพบวัตถุติดค้าง: เปิดฝาล่างค้างที่ 70° และแจ้งเตือนกลับ Web/App ทันที
void enterChuteJammedState(float distCm, unsigned long nowLoop, const char* reasonMsg) {
  isUltrasonicActive = false;
  chuteJammed = true;
  jamClearConfirmCount = 0;
  bottomDropState = DROP_JAMMED;
  bottomDropStageStartedMs = nowLoop;
  lastDropUltrasonicPollMs = nowLoop;
  currentBottomAngle = 70;
  servoBottom.write(currentBottomAngle);
  Serial.printf("[Drop] CHUTE JAMMED! Keeping bottom servo open at 70° (%s, dist=%.1f cm)\n", reasonMsg, distCm);
  broadcastSensorStatus("CHUTE_JAMMED", distCm, true);
}

/**
 * 3. เมื่อ Smartphone ประมวลผล AI และคำนวณราคา/คะแนนเรียบร้อย (PROCESS_DONE):
 *    - สั่ง Servo เปิดช่องหย่อนขวดด้านล่าง จาก 0 องศา เป็น 70 องศา
 *    - หน่วงเวลาค้างไว้ (BOTTOM_DROP_WAIT_MS = 1500 ms) + ตรวจ Ultrasonic ช่องหย่อน (PIN_ULTRA_TRIG / PIN_ULTRA_ECHO)
 *      ว่าขวดตกลงถังเก็บพ้นช่องหย่อนแล้วหรือไม่ ก่อนสั่ง Servo ล่างหมุนปิดกลับ 70 -> 0 องศา
 *    - หากตรวจพบขวดค้างเกินเวลาสูงสุด จะ "ไม่สั่งปิดทับ" (เปิดค้างที่ 70° เพื่อป้องกัน Servo พัง) และส่ง CHUTE_JAMMED ทันที
 */
void onAiProcessCompleted() {
  isUltrasonicActive = false;
  chuteJammed = false;
  jamClearConfirmCount = 0;

  // เปิดช่องหย่อนขวดด้านล่าง 0 -> 70 องศา แล้วค้างไว้ให้ขวดตกลงถังก่อนเช็กปิดกลับ
  currentBottomAngle = 70;
  servoBottom.write(currentBottomAngle);
  bottomDropState = DROP_HOLDING_OPEN;
  bottomDropStageStartedMs = millis();
  lastDropUltrasonicPollMs = bottomDropStageStartedMs;
  Serial.printf("[Drop] Bottom servo opened to 70°, waiting >= %lu ms for bottle to fall...\n", BOTTOM_DROP_WAIT_MS);
}

// จัดการลำดับเวลาการเปิด-ปิด Servo ช่องปล่อยขวดด้านล่างใน loop() แบบ Non-blocking พร้อมระบบกันขวดค้าง
void processBottomDropSequence(unsigned long nowLoop) {
  if (bottomDropState == DROP_IDLE) return;

  if (bottomDropState == DROP_HOLDING_OPEN) {
    unsigned long elapsed = nowLoop - bottomDropStageStartedMs;
    if (elapsed < BOTTOM_DROP_WAIT_MS) {
      return; // ยังรอไม่ครบเวลาขั้นต่ำที่ตั้งไว้
    }

    if (nowLoop - lastDropUltrasonicPollMs < 100) {
      return;
    }
    lastDropUltrasonicPollMs = nowLoop;

    float distCm = 999.0;
    bool blocked = isChuteBlockedByUltrasonic(distCm);

    if (blocked) {
      if (elapsed < (BOTTOM_DROP_WAIT_MS + BOTTOM_DROP_EXTRA_MAX_MS)) {
        Serial.printf("[Drop] Bottle still in chute (%.1f cm), holding servo open...\n", distCm);
        return;
      }
      // ครบเวลาสูงสุดแล้วยังพบขวดค้างในช่อง -> ห้ามหมุนปิดทับ! เปิดค้างที่ 70° และแจ้ง CHUTE_JAMMED
      enterChuteJammedState(distCm, nowLoop, "Ultrasonic detected object still inside chute");
      return;
    }

    // ช่องหย่อนโล่งแล้ว -> หน่วงเพิ่มสั้นๆ อีก 250 ms เผื่อท้ายขวดหลุดพ้นบานพับ
    bottomDropState = DROP_CLEAR_SETTLE;
    bottomDropStageStartedMs = nowLoop;
    return;
  }

  if (bottomDropState == DROP_CLEAR_SETTLE) {
    if (nowLoop - bottomDropStageStartedMs < 250) {
      return;
    }

    // เช็ก Ultrasonic ช่องหย่อน (PIN_ULTRA_TRIG/PIN_ULTRA_ECHO) ย้ำอีกรอบก่อนสั่ง Servo Bottom หมุนปิด
    float distCm = 999.0;
    if (isChuteBlockedByUltrasonic(distCm)) {
      enterChuteJammedState(distCm, nowLoop, "Object re-detected right before closing");
      return;
    }

    Serial.println("[Drop] Chute clear confirmed -> closing bottom servo (70° -> 0°)");
    currentBottomAngle = 0;
    servoBottom.write(currentBottomAngle);
    bottomDropState = DROP_CLOSING_WAIT;
    bottomDropStageStartedMs = nowLoop;
    return;
  }

  if (bottomDropState == DROP_CLOSING_WAIT) {
    unsigned long closeElapsed = nowLoop - bottomDropStageStartedMs;

    // ระหว่างกำลังปิด 70° -> 0° ให้คอยเช็ก Ultrasonic ด้วย เผื่อมีวัตถุหล่นขวางกะทันหันจะได้รีบเปิดกลับ 70°
    if (nowLoop - lastDropUltrasonicPollMs >= 100) {
      lastDropUltrasonicPollMs = nowLoop;
      float distCm = 999.0;
      if (isChuteBlockedByUltrasonic(distCm)) {
        enterChuteJammedState(distCm, nowLoop, "Object obstructed bottom servo while closing");
        return;
      }
    }

    if (closeElapsed < SERVO_CLOSE_SETTLE_MS) {
      return;
    }

    // หากเปิดใช้ Limit Switch และสวิตช์ล่างยังไม่แตะ 0° ให้รอเพิ่มได้ถึง 900 ms ก่อนตีว่าฝาค้างและเปิดกลับ 70°
    if (useServoLimitSwitch && !isBottomLimitAtHome()) {
      if (closeElapsed < 900) {
        return;
      }
      enterChuteJammedState(lastChuteDistanceCm, nowLoop, "Bottom limit switch did not confirm 0°");
      return;
    }

    bottomDropState = DROP_IDLE;
    chuteJammed = false;

    // หลังปิดช่องล่างสนิทแล้ว ให้ตรวจระดับถังเก็บขวดทันทีว่าเต็มระหว่างรอบใช้งานหรือไม่
    measureBinLevelWithUltrasonic();
    if (isBinFull()) {
      isUltrasonicActive = false;
      currentTopAngle = 0;
      servoTop.write(0);
      Serial.printf("[Drop] Bin is now FULL (%.1f cm / %d%%) -> aborting session for maintenance!\n",
                    lastBinDistanceCm, lastBinFillPercent);
      broadcastSensorStatus("BIN_FULL_MID_SESSION", -1.0, true);
      return;
    }

    // ถังยังไม่เต็ม -> เปิดฝาด้านบน (0 -> 60 องศา) และเริ่มวัด Ultrasonic สำหรับขวดถัดไป
    currentTopAngle = 60;
    servoTop.write(currentTopAngle);
    delay(300);

    isUltrasonicActive = true;
    broadcastSensorStatus("NEXT_BOTTLE_READY");
    return;
  }

  if (bottomDropState == DROP_JAMMED) {
    // โหมดตัดจบรอเจ้าหน้าที่มาจัดการ: คง Servo ล่างเปิดค้างที่ 70° และปิดฝาบนไว้ที่ 0°
    // จนกว่าเจ้าหน้าที่จะนำวัตถุที่ติดค้างออกและกด Retry / Admin Reset (RETRY_DROP_CLOSE / RESET_HOME)
    return;
  }
}

/**
 * 4. เมื่อจบการทำงาน (END_SESSION):
 *    - สั่งปิดการทำงานของ Sensor ทุกตัวให้กลับไปยังจุดเริ่มต้น (Servo บน 0°, ล่าง 0°, ปิดไฟ LED)
 *    - แต่ถ้ายังตรวจพบขวดค้างในช่องหย่อน จะไม่สั่งปิด Servo ล่างทับขวด และแจ้ง CHUTE_JAMMED
 */
void endSessionAndEnterLowPower() {
  bottomDropState = DROP_IDLE;
  isUltrasonicActive = false;

  // ปิดฝาบนและไฟ LED เสมอ
  currentTopAngle = 0;
  servoTop.write(0);
  setLedRelay(false);

  // เช็ก Ultrasonic ช่องหย่อนก่อนปิดฝาล่าง เพื่อไม่ให้หนีบขวดกรณีผู้ใช้กดยกเลิกตอนขวดค้าง
  float chuteDistCm = 999.0;
  if (chuteJammed || isChuteBlockedByUltrasonic(chuteDistCm)) {
    enterChuteJammedState(chuteDistCm, millis(), "Cannot close bottom servo on END_SESSION because chute is blocked");
    isLowPowerMode = true;
    return;
  }

  chuteJammed = false;
  currentBottomAngle = 0;
  servoBottom.write(0);

  // รอให้ขวดตกลงถังนิ่งก่อนแล้วจึงวัดระดับถังเก็บขวดและเช็ก Ultrasonic ช่องหย่อน (ทำงานตอน Logout กลับหน้าแรก)
  delay(350);
  measureBinLevelWithUltrasonic();
  measureChuteUltrasonicHealth();

  isLowPowerMode = true;
  broadcastSensorStatus("SLEEP_ACK", -1.0, true);

  // คง Wi-Fi / mDNS ให้ตื่นพร้อมรับ WebSocket ตลอดเวลา (ไม่ใช้ LIGHT_SLEEP_T เพราะทำให้ mDNS kiosk.local และ WS หลับ/ค้าง)
  WiFi.setSleepMode(WIFI_NONE_SLEEP);
  wifi_set_sleep_type(NONE_SLEEP_T);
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
      WiFi.setSleepMode(WIFI_NONE_SLEEP);
      wifi_set_sleep_type(NONE_SLEEP_T);
      // ส่งสถานะตอบกลับทันทีเพื่อไม่ให้ WebSocket Handshake ค้าง และตั้งค่าวัด Ultrasonic ใน loop()
      broadcastSensorStatus("SENSOR_STATUS", -1.0, false);
      pendingBinMeasure = true;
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
        measureBinLevelWithUltrasonic();
        measureChuteUltrasonicHealth();
        broadcastSensorStatus("SENSOR_STATUS", -1.0, true);
      }
      else if (cmd == "CHECK_BIN_LEVEL") {
        measureBinLevelWithUltrasonic();
        measureChuteUltrasonicHealth();
        broadcastSensorStatus("BIN_STATUS", -1.0, true);
      }
      else if (cmd == "SET_CONFIG") {
        if (!err) {
          if (doc.containsKey("detect_cm")) DETECT_DISTANCE_CM = doc["detect_cm"].as<float>();
          if (doc.containsKey("bin_empty_cm")) BIN_EMPTY_DISTANCE_CM = doc["bin_empty_cm"].as<float>();
          if (doc.containsKey("bin_full_cm")) BIN_FULL_DISTANCE_CM = doc["bin_full_cm"].as<float>();
          if (doc.containsKey("drop_wait_ms")) {
            unsigned long requestedWait = doc["drop_wait_ms"].as<unsigned long>();
            if (requestedWait >= 500 && requestedWait <= 10000) {
              BOTTOM_DROP_WAIT_MS = requestedWait;
            }
          }
          if (doc.containsKey("use_limit_switch")) {
            useServoLimitSwitch = doc["use_limit_switch"].as<bool>();
            configureLimitSwitchPins();
          }
          if (doc.containsKey("simulate_missing_sensors")) {
            simulateMissingSensors = doc["simulate_missing_sensors"].as<bool>();
          }
          Serial.printf("[Config] Updated distances: detect=%.1f empty=%.1f full=%.1f | drop_wait=%lums | limit_switch=%s | sim_missing=%s\n",
                        DETECT_DISTANCE_CM, BIN_EMPTY_DISTANCE_CM, BIN_FULL_DISTANCE_CM,
                        BOTTOM_DROP_WAIT_MS, useServoLimitSwitch ? "ON" : "OFF",
                        simulateMissingSensors ? "ON" : "OFF");
        }
        measureBinLevelWithUltrasonic();
        measureChuteUltrasonicHealth();
        broadcastSensorStatus("CONFIG_ACK", -1.0, true);
      }
      else if (cmd == "START_SESSION") {
        startBottleSession();
      }
      else if (cmd == "SIMULATE_DETECT") {
        float simDist = (!err && doc.containsKey("distance_cm")) ? doc["distance_cm"].as<float>() : 9.5;
        onBottleDetectedByUltrasonic(simDist);
      }
      else if (cmd == "PROCESS_DONE") {
        onAiProcessCompleted();
      }
      else if (cmd == "RETRY_DROP_CLOSE") {
        float distCm = 999.0;
        if (isChuteBlockedByUltrasonic(distCm)) {
          enterChuteJammedState(distCm, millis(), "Manual retry still sees object in chute");
        } else {
          chuteJammed = false;
          jamClearConfirmCount = 0;
          currentBottomAngle = 0;
          servoBottom.write(0);
          bottomDropState = DROP_CLOSING_WAIT;
          bottomDropStageStartedMs = millis();
        }
      }
      else if (cmd == "END_SESSION") {
        endSessionAndEnterLowPower();
      }
      else if (cmd == "RESET_HOME") {
        wifi_set_sleep_type(NONE_SLEEP_T);
        bottomDropState = DROP_IDLE;
        isUltrasonicActive = false;
        isLowPowerMode = true;
        currentTopAngle = 0;
        servoTop.write(0);
        setLedRelay(false);

        float resetChuteDist = 999.0;
        if (isChuteBlockedByUltrasonic(resetChuteDist)) {
          enterChuteJammedState(resetChuteDist, millis(), "RESET_HOME blocked while object still in chute");
          return;
        }

        chuteJammed = false;
        jamClearConfirmCount = 0;
        currentBottomAngle = 0;
        servoBottom.write(0);
        delay(200);
        measureBinLevelWithUltrasonic();
        measureChuteUltrasonicHealth();
        broadcastSensorStatus("SENSOR_STATUS", -1.0, true);
      }
      // ควบคุม Relay ไฟ LED ส่องสว่างช่องถ่ายรูปโดยตรง (สำหรับแอดมินทดสอบ)
      else if (cmd == "LED_ON") {
        setLedRelay(true);
        broadcastSensorStatus("LED_ON_ACK");
      }
      else if (cmd == "LED_OFF") {
        setLedRelay(false);
        broadcastSensorStatus("LED_OFF_ACK");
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
      // สั่งล้างค่า Wi-Fi ที่จำไว้ เพื่อเปิดโหมด Kiosk_WiFi_Setup ตั้งค่า Router/Hotspot ใหม่ได้โดยไม่ต้องต่อ USB
      else if (cmd == "RESET_WIFI") {
        broadcastSensorStatus("RESET_WIFI_ACK");
        delay(300);
        WiFiManager wm;
        wm.resetSettings();
        ESP.restart();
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
  pinMode(PIN_BIN_ULTRA_TRIG, OUTPUT);
  pinMode(PIN_BIN_ULTRA_ECHO, INPUT);
  // กำหนดระดับสัญญาณปิด Relay ล่วงหน้าก่อนตั้งเป็น OUTPUT เพื่อลดจังหวะไฟกระพริบตอนบูต
  digitalWrite(PIN_RELAY_LED, RELAY_OFF);
  digitalWrite(PIN_RELAY_CHARGER, RELAY_OFF);
  pinMode(PIN_RELAY_LED, OUTPUT);
  pinMode(PIN_RELAY_CHARGER, OUTPUT);

  // ปิด Relay เริ่มต้น
  setLedRelay(false);
  digitalWrite(PIN_RELAY_CHARGER, RELAY_OFF);

  // ตั้งค่า Limit Switch (หากเปิดใช้งาน)
  configureLimitSwitchPins();
  lastReportedTopLimit = isTopLimitAtHome();
  lastReportedBottomLimit = isBottomLimitAtHome();

  // ตั้งค่า Servo ให้อยู่ที่องศาเริ่มต้น (0 องศา)
  servoTop.attach(PIN_SERVO_TOP);
  servoBottom.attach(PIN_SERVO_BOTTOM);
  servoTop.write(0);
  servoBottom.write(0);
  currentTopAngle = 0;
  currentBottomAngle = 0;

  // วัดระดับถังเก็บขวดและตรวจเช็ก Ultrasonic ช่องหย่อนเริ่มต้นตอนบูต 1 ครั้ง
  delay(200);
  measureBinLevelWithUltrasonic();
  measureChuteUltrasonicHealth();

  // เชื่อมต่อ Wi-Fi ผ่าน WiFiManager (จำค่า Router/Hotspot ไว้ในบอร์ด ไม่ต้องแก้โค้ด .ino)
  WiFi.mode(WIFI_STA);
  WiFi.setSleepMode(WIFI_NONE_SLEEP);
  wifi_set_sleep_type(NONE_SLEEP_T);
  WiFi.setAutoReconnect(true);
  WiFi.persistent(true);

  WiFiManager wm;
#if USE_STATIC_IP
  wm.setSTAStaticIPConfig(LOCAL_IP, GATEWAY_IP, SUBNET_MASK, PRIMARY_DNS);
#endif
  wm.setConnectTimeout(15);
  wm.setConnectRetries(3);
  wm.setConfigPortalTimeout(180); // หากยังไม่ได้ตั้งค่าใน 3 นาที จะรีสตาร์ทเพื่อลองเชื่อมต่อใหม่

  Serial.println("[WiFiManager] Connecting to saved Wi-Fi or starting Config Portal...");
  bool connected = wm.autoConnect(SETUP_AP_SSID, SETUP_AP_PASS);

  if (connected && WiFi.status() == WL_CONNECTED) {
    Serial.print("[WiFi] Connected! IP: ");
    Serial.print(WiFi.localIP());
    Serial.print(" | WebSocket URL: ws://");
    Serial.print(WiFi.localIP());
    Serial.println(":81");
  } else {
    Serial.println("[WiFi] Portal timeout / not connected -> Restarting ESP8266...");
    delay(1000);
    ESP.restart();
  }

  // เปิด mDNS เพื่อให้เรียกผ่าน ws://kiosk.local:81 หรือ ws://kiosk-slotN.local:81 ได้ด้วย
  if (MDNS.begin(MDNS_HOSTNAME)) {
    MDNS.addService("ws", "tcp", 81);
    Serial.printf("[mDNS] Started (Slot #%d): ws://%s.local:81\n", KIOSK_SLOT_ID, MDNS_HOSTNAME);
  }

  // เริ่มต้น WebSocket Server ที่พอร์ต 81
  webSocket.begin();
  webSocket.onEvent(onWebSocketEvent);
  Serial.println("[WebSocket] Server started on port 81");
}

void maintainWifiConnection() {
  unsigned long now = millis();
  if (now - lastWifiCheckMs < WIFI_CHECK_INTERVAL_MS) {
    return;
  }
  lastWifiCheckMs = now;

  if (WiFi.status() == WL_CONNECTED) {
    bool wasDisconnected = (wifiDisconnectedSinceMs != 0);
    wifiDisconnectedSinceMs = 0;
    if (wasDisconnected) {
      Serial.println("[WiFi] Reconnected! Restarting mDNS responder...");
      if (MDNS.begin(MDNS_HOSTNAME)) {
        MDNS.addService("ws", "tcp", 81);
        MDNS.announce();
      }
    }
    return;
  }

  if (wifiDisconnectedSinceMs == 0) {
    wifiDisconnectedSinceMs = now;
  }

  Serial.println("[WiFi] Disconnected from Router, attempting reconnect...");
  WiFi.reconnect();

  // หาก Router บูตช้าหรือสัญญาณหลุดเกิน 3 นาที ให้รีสตาร์ท ESP8266 เพื่อกันบอร์ดค้าง
  if (now - wifiDisconnectedSinceMs >= WIFI_RESTART_TIMEOUT_MS) {
    Serial.println("[WiFi] Reconnect timeout (3 min) -> Restarting ESP8266...");
    delay(200);
    ESP.restart();
  }
}

void loop() {
  maintainWifiConnection();
  webSocket.loop();
  MDNS.update();

  // ประกาศ mDNS (kiosk.local) เป็นระยะ เพื่อไม่ให้ Router/Windows/Android ทำ cache หลุดจนต้องกด Reset บอร์ด
  unsigned long nowLoop = millis();
  if (WiFi.status() == WL_CONNECTED && (nowLoop - lastMdnsAnnounceMs >= MDNS_ANNOUNCE_INTERVAL_MS)) {
    lastMdnsAnnounceMs = nowLoop;
    MDNS.announce();
  }

  // วัดระดับถังขวดและตรวจ Ultrasonic ช่องหย่อนแบบไม่บล็อกจังหวะ WebSocket handshake
  if (pendingBinMeasure) {
    pendingBinMeasure = false;
    measureBinLevelWithUltrasonic();
    measureChuteUltrasonicHealth();
    broadcastSensorStatus("BIN_STATUS", -1.0, true);
  }

  // จัดการจังหวะเปิดค้าง/รอขวดตกลงถังแล้วค่อยหมุน Servo ล่างกลับ 0°
  processBottomDropSequence(nowLoop);

  // ตรวจเช็กการเปลี่ยนแปลงของ Limit Switch ขณะ Standby (เช่น กรณีฝาถูกงัด/ค้าง)
  if (useServoLimitSwitch && bottomDropState == DROP_IDLE && !isUltrasonicActive && (nowLoop - lastLimitCheckMs >= LIMIT_CHECK_INTERVAL_MS)) {
    lastLimitCheckMs = nowLoop;
    bool curTopLimit = isTopLimitAtHome();
    bool curBottomLimit = isBottomLimitAtHome();
    if (curTopLimit != lastReportedTopLimit || curBottomLimit != lastReportedBottomLimit) {
      lastReportedTopLimit = curTopLimit;
      lastReportedBottomLimit = curBottomLimit;
      broadcastSensorStatus("SENSOR_STATUS", -1.0, true);
    }
  }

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
