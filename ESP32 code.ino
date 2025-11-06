#include <WiFi.h>
#include <HTTPClient.h>
#include <DHT.h>
#include <OneWire.h>
#include <DallasTemperature.h>
#include <NTPClient.h>
#include <WiFiUdp.h>
#include <time.h>

// WiFi credentials
const char* ssid = "Kharisma";
const char* password = "janganlupasenyum72";

// Server PHP
const char* serverName = "http://192.168.1.7/serversIOT/data.php";

// DHT11 Setup
#define DHTPIN 4
#define DHTTYPE DHT11
DHT dht(DHTPIN, DHTTYPE);

// DS18B20 Setup
#define ONE_WIRE_BUS 5
OneWire oneWire(ONE_WIRE_BUS);
DallasTemperature sensors(&oneWire);

// Analog pin
#define TDS_PIN 34
#define PH_PIN 35

// NTP Client
WiFiUDP ntpUDP;
NTPClient timeClient(ntpUDP, "pool.ntp.org", 25200); // GMT+7

unsigned long lastSend = 0;
const unsigned long interval = 30000; // 30 detik

float tdsOffset = -1999.39;

#define MAX_DATA_COUNT 5
float suhuUdaraData[MAX_DATA_COUNT] = {0};
float kelembapanData[MAX_DATA_COUNT] = {0};
float suhuAirData[MAX_DATA_COUNT] = {0};
float tdsData[MAX_DATA_COUNT] = {0};
float phData[MAX_DATA_COUNT] = {0};
int dataCount = 0;

bool connectWiFi() {
  WiFi.begin(ssid, password);
  Serial.print("Menghubungkan ke WiFi");
  int retries = 0;
  while (WiFi.status() != WL_CONNECTED && retries < 10) {
    delay(1000);
    Serial.print(".");
    retries++;
  }
  Serial.println(WiFi.status() == WL_CONNECTED ? "\nWiFi Terhubung." : "\nGagal Terhubung ke WiFi.");
  return WiFi.status() == WL_CONNECTED;
}

float calculateAverage(float data[], int count) {
  float sum = 0;
  for (int i = 0; i < count; i++) sum += data[i];
  return (count > 0) ? (sum / count) : NAN;
}

bool hasValidData(float data[], int size) {
  for (int i = 0; i < size; i++) {
    if (!isnan(data[i])) return true;
  }
  return false;
}

void sendDataToServer(float suhuUdara, float kelembapan, float suhuAir, float tds, float ph, String timestamp) {
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    if (http.begin(serverName)) {
      http.addHeader("Content-Type", "application/x-www-form-urlencoded");
      String postData = "suhu_udara=" + String(suhuUdara, 2) +
                        "&kelembapan=" + String(kelembapan, 2) +
                        "&suhu_air=" + String(suhuAir, 2) +
                        "&tds=" + String(tds, 2) +
                        "&ph=" + String(ph, 2) +
                        "&timestamp=" + timestamp;

      int response = http.POST(postData);
      if (response == 200) {
        Serial.println("Data berhasil dikirim.");
      } else {
        Serial.print("Gagal kirim data. Kode: ");
        Serial.println(response);
      }
      http.end();
    } else {
      Serial.println("Tidak dapat terhubung ke server.");
    }
  }
}

void setup() {
  Serial.begin(115200);
  dht.begin();
  sensors.begin();
  if (!connectWiFi()) {
    delay(10000);
    ESP.restart();
  }
  timeClient.begin();
}

void loop() {
  if ((millis() - lastSend) > interval) {
    lastSend = millis();

    timeClient.update();
    time_t rawTime = timeClient.getEpochTime();
    struct tm* timeInfo = localtime(&rawTime);
    char dateBuffer[25];
    strftime(dateBuffer, sizeof(dateBuffer), "%Y-%m-%d %H:%M:%S", timeInfo);
    String timestamp = String(dateBuffer);

    // Baca sensor
    float suhuUdara = dht.readTemperature();
    float kelembapan = dht.readHumidity();
    sensors.requestTemperatures();
    float suhuAir = sensors.getTempCByIndex(0);
    int tdsADC = analogRead(TDS_PIN);
    float tds = (float)tdsADC * 5.0 / 4096.0 * 500 + tdsOffset;
    int phADC = analogRead(PH_PIN);
    float ph = (float)phADC * 14.0 / 4095.0;  // Kalibrasi sesuai sensor

    // Validasi pembacaan
    bool validSuhuUdara = !isnan(suhuUdara);
    bool validKelembapan = !isnan(kelembapan);
    bool validSuhuAir = !isnan(suhuAir);
    bool validTDS = (tds > 0);
    bool validPH = (ph > 0 && ph <= 14);

    bool semuaValid = validSuhuUdara && validKelembapan && validSuhuAir && validTDS && validPH;

    // Pastikan ada minimal 1 data valid untuk setiap sensor sebelum kirim pertama
    static bool initialized = false;
    if (!initialized) {
      if (semuaValid) {
        initialized = true;
      } else {
        Serial.println("Menunggu data valid awal untuk semua sensor...");
        return;
      }
    }

    // Ganti nilai tidak valid dengan rata-rata jika tersedia
    if (!validSuhuUdara) {
      suhuUdara = calculateAverage(suhuUdaraData, dataCount);
      Serial.println("Suhu udara tidak valid. Menggunakan rata-rata.");
    }

    if (!validKelembapan) {
      kelembapan = calculateAverage(kelembapanData, dataCount);
      Serial.println("Kelembapan tidak valid. Menggunakan rata-rata.");
    }

    if (!validSuhuAir) {
      suhuAir = calculateAverage(suhuAirData, dataCount);
      Serial.println("Suhu air tidak valid. Menggunakan rata-rata.");
    }

    if (!validTDS) {
      tds = calculateAverage(tdsData, dataCount);
      Serial.println("TDS tidak valid. Menggunakan rata-rata.");
    }

    if (!validPH) {
      ph = calculateAverage(phData, dataCount);
      Serial.println("pH tidak valid. Menggunakan rata-rata.");
    }

    // Tambahkan data jika valid (untuk menyusun history)
    if (dataCount < MAX_DATA_COUNT) {
      suhuUdaraData[dataCount] = suhuUdara;
      kelembapanData[dataCount] = kelembapan;
      suhuAirData[dataCount] = suhuAir;
      tdsData[dataCount] = tds;
      phData[dataCount] = ph;
      dataCount++;
    } else {
      for (int i = 1; i < MAX_DATA_COUNT; i++) {
        suhuUdaraData[i - 1] = suhuUdaraData[i];
        kelembapanData[i - 1] = kelembapanData[i];
        suhuAirData[i - 1] = suhuAirData[i];
        tdsData[i - 1] = tdsData[i];
        phData[i - 1] = phData[i];
      }
      suhuUdaraData[MAX_DATA_COUNT - 1] = suhuUdara;
      kelembapanData[MAX_DATA_COUNT - 1] = kelembapan;
      suhuAirData[MAX_DATA_COUNT - 1] = suhuAir;
      tdsData[MAX_DATA_COUNT - 1] = tds;
      phData[MAX_DATA_COUNT - 1] = ph;
    }

    // Kirim data
    sendDataToServer(suhuUdara, kelembapan, suhuAir, tds, ph, timestamp);
  }
}
