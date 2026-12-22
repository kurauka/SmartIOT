#include <Arduino.h>
#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <WiFiClientSecureBearSSL.h>
#include <ArduinoJson.h>
#include <time.h>
#include "secrets.h"

static const char *FIRMWARE_VERSION = "1.0.1";
static const uint32_t POLL_INTERVAL_MS = 2500;
static const uint32_t STATUS_INTERVAL_MS = 15000;
static uint32_t lastPoll = 0;
static uint32_t lastStatus = 0;
static uint32_t lastReconnectAttempt = 0;
static uint32_t lastTimeSyncLog = 0;
static bool ledOn = false;
static bool wasConnected = false;
static bool clockReady = false;
static long lastCommandIdApplied = 0;

String endpoint(const char *path) { return String(API_BASE_URL) + path; }
void setLed(bool on) { ledOn = on; digitalWrite(LED_BUILTIN, on ? LOW : HIGH); }

bool postJson(const String &path, JsonDocument &doc, String *response = nullptr) {
  if (WiFi.status() != WL_CONNECTED) return false;
  BearSSL::WiFiClientSecure client;
  BearSSL::X509List trustAnchor(ROOT_CA_PEM);
  client.setTrustAnchors(&trustAnchor);
  HTTPClient http;
  http.setTimeout(5000);
  if (!http.begin(client, endpoint(path.c_str()))) return false;
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Authorization", String("Bearer ") + DEVICE_TOKEN);
  String payload; serializeJson(doc, payload);
  const int code = http.POST(payload);
  const String body = code > 0 ? http.getString() : String();
  if (response && code > 0) *response = body;
  if (code < 0) Serial.printf("POST %s failed: %s\n", path.c_str(), http.errorToString(code).c_str());
  else if (code < 200 || code >= 300) Serial.printf("POST %s returned HTTP %d: %s\n", path.c_str(), code, body.c_str());
  http.end();
  return code >= 200 && code < 300;
}

void reportStatus() {
  if (WiFi.status() != WL_CONNECTED) return;
  JsonDocument doc;
  doc["device_id"] = DEVICE_ID;
  doc["led_state"] = ledOn ? "ON" : "OFF";
  doc["wifi_rssi"] = WiFi.RSSI();
  doc["ip_address"] = WiFi.localIP().toString();
  doc["firmware_version"] = FIRMWARE_VERSION;
  doc["uptime"] = millis() / 1000UL;
  if (!postJson("/api/device-status.php", doc)) Serial.println("Status report failed");
}

void acknowledge(long commandId, bool success, const char *message) {
  JsonDocument doc;
  doc["command_id"] = commandId;
  doc["success"] = success;
  doc["message"] = message;
  if (!postJson("/api/acknowledge.php", doc)) Serial.println("Command acknowledgement failed");
}

void pollCommand() {
  if (WiFi.status() != WL_CONNECTED) return;
  long commandId = 0;
  String command;
  {
    BearSSL::WiFiClientSecure client;
    BearSSL::X509List trustAnchor(ROOT_CA_PEM);
    client.setTrustAnchors(&trustAnchor);
    HTTPClient http;
    http.setTimeout(5000);
    if (!http.begin(client, endpoint("/api/device-command.php"))) return;
    http.addHeader("Authorization", String("Bearer ") + DEVICE_TOKEN);
    const int code = http.GET();
    if (code >= 200 && code < 300) {
      JsonDocument doc;
      const String response = http.getString();
      const DeserializationError err = deserializeJson(doc, response);
      if (!err && !doc["command"].isNull()) {
        commandId = doc["command"]["id"] | 0L;
        command = doc["command"]["command"] | "";
      }
    } else if (code < 0) Serial.printf("Command poll failed: %s\n", http.errorToString(code).c_str());
    else Serial.printf("Command poll returned HTTP %d: %s\n", code, http.getString().c_str());
    http.end();
  } // Release the poll TLS client before opening separate POST connections.

  if (commandId <= 0) return;
  if (command == "ON" || command == "OFF") {
    if (commandId != lastCommandIdApplied) {
      setLed(command == "ON");
      lastCommandIdApplied = commandId;
      // Report physical pin state before acknowledging; server UI only trusts this report.
      reportStatus();
      Serial.printf("Command %ld applied: %s\n", commandId, command.c_str());
    }
    // Retry acknowledgement on later polls if a transient connection error occurs.
    acknowledge(commandId, true, command == "ON" ? "Onboard LED switched on" : "Onboard LED switched off");
  } else {
    acknowledge(commandId, false, "Unsupported command");
  }
}

void startWifi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  lastReconnectAttempt = millis();
  Serial.printf("Wi-Fi connection started (status %d); retry is scheduled if needed\n", static_cast<int>(WiFi.status()));
}

void setup() {
  Serial.begin(115200);
  Serial.printf("ESP8266 firmware %s starting for device %s\n", FIRMWARE_VERSION, DEVICE_ID);
  pinMode(LED_BUILTIN, OUTPUT);
  setLed(false); // ESP8266 onboard LED is active-low.
  WiFi.setAutoReconnect(true);
  startWifi();
}

void loop() {
  const uint32_t now = millis();
  const bool connected = WiFi.status() == WL_CONNECTED;
  if (!connected && now - lastReconnectAttempt >= 10000) startWifi();
  if (!connected && clockReady) {
    clockReady = false;
    Serial.println("Wi-Fi lost; will resynchronize clock after reconnecting");
  }
  if (connected && !wasConnected) {
    Serial.printf("Wi-Fi connected: %s\n", WiFi.localIP().toString().c_str());
    configTime(0, 0, "pool.ntp.org", "time.nist.gov", "time.google.com");
    lastTimeSyncLog = now;
    Serial.println("Synchronizing clock before HTTPS certificate validation...");
  }
  wasConnected = connected;
  if (connected && !clockReady) {
    const time_t currentTime = time(nullptr);
    if (currentTime >= 1700000000) {
      clockReady = true;
      lastStatus = millis() - STATUS_INTERVAL_MS;
      Serial.printf("Clock synchronized: %s", ctime(&currentTime));
    } else {
      if (now - lastTimeSyncLog >= 5000) {
        lastTimeSyncLog = now;
        Serial.println("Waiting for NTP time; HTTPS requests paused");
      }
      delay(10);
      return;
    }
  }
  if (connected && clockReady && now - lastPoll >= POLL_INTERVAL_MS) { lastPoll = now; pollCommand(); }
  if (connected && clockReady && now - lastStatus >= STATUS_INTERVAL_MS) { lastStatus = now; reportStatus(); }
  yield();
}
