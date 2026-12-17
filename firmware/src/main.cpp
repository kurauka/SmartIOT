#include <Arduino.h>
#include <ESP8266WiFi.h>
#include <ESP8266HTTPClient.h>
#include <WiFiClientSecureBearSSL.h>
#include <ArduinoJson.h>
#include "secrets.h"

static const char *FIRMWARE_VERSION = "1.0.0";
static const uint32_t POLL_INTERVAL_MS = 2500;
static const uint32_t STATUS_INTERVAL_MS = 15000;
static uint32_t lastPoll = 0;
static uint32_t lastStatus = 0;
static uint32_t lastReconnectAttempt = 0;
static bool ledOn = false;
static bool wasConnected = false;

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
  if (response && code > 0) *response = http.getString();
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
    const DeserializationError err = deserializeJson(doc, http.getString());
    if (!err && !doc["command"].isNull()) {
      const long id = doc["command"]["id"] | 0L;
      const String command = doc["command"]["command"] | "";
      if (command == "ON" || command == "OFF") {
        setLed(command == "ON");
        // Report physical pin state before acknowledging; server UI only trusts this report.
        reportStatus();
        acknowledge(id, true, command == "ON" ? "Onboard LED switched on" : "Onboard LED switched off");
        Serial.printf("Command %ld executed: %s\n", id, command.c_str());
      } else if (id > 0) {
        acknowledge(id, false, "Unsupported command");
      }
    }
  } else if (code < 0) Serial.printf("Command poll failed: %s\n", http.errorToString(code).c_str());
  http.end();
}

void startWifi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  lastReconnectAttempt = millis();
  Serial.println("Wi-Fi connection started; retry is scheduled if needed");
}

void setup() {
  Serial.begin(115200);
  pinMode(LED_BUILTIN, OUTPUT);
  setLed(false); // ESP8266 onboard LED is active-low.
  WiFi.setAutoReconnect(true);
  startWifi();
}

void loop() {
  const uint32_t now = millis();
  const bool connected = WiFi.status() == WL_CONNECTED;
  if (!connected && now - lastReconnectAttempt >= 10000) startWifi();
  if (connected && !wasConnected) {
    Serial.printf("Wi-Fi connected: %s\n", WiFi.localIP().toString().c_str());
    reportStatus();
  }
  wasConnected = connected;
  if (connected && now - lastPoll >= POLL_INTERVAL_MS) { lastPoll = now; pollCommand(); }
  if (connected && now - lastStatus >= STATUS_INTERVAL_MS) { lastStatus = now; reportStatus(); }
  yield();
}
