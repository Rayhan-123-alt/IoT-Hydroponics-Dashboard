<?php
require 'db_config.php'; // Koneksi ke database
require 'cache.php';     // Fungsi cache: getCache() & setCache()

header('Content-Type: application/json; charset=utf-8');
// Tambahkan CORS jika dibutuhkan
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Aktifkan kompresi output GZIP
if (!ob_start("ob_gzhandler")) ob_start();

// Logging request lokal
file_put_contents('log.txt', date('Y-m-d H:i:s') . " - " . print_r($_REQUEST, true) . "\n", FILE_APPEND);

// Fungsi validasi timestamp
function isValidDateTime($dateStr) {
    $d = DateTime::createFromFormat('Y-m-d H:i:s', $dateStr);
    return $d && $d->format('Y-m-d H:i:s') === $dateStr;
}

// ===== Rate Limiting Per IP =====
$rateLimit = 100; // max 100 request per menit
$rateFile = sys_get_temp_dir() . '/rate_limit_' . md5($_SERVER['REMOTE_ADDR']) . '.json';
$now = time();
$rateData = ['count' => 0, 'timestamp' => $now];

if (file_exists($rateFile)) {
    $rateData = json_decode(file_get_contents($rateFile), true);
    if ($now - $rateData['timestamp'] < 60) {
        $rateData['count']++;
    } else {
        $rateData = ['count' => 1, 'timestamp' => $now];
    }
} else {
    $rateData = ['count' => 1, 'timestamp' => $now];
}

if ($rateData['count'] > $rateLimit) {
    http_response_code(429); // Too Many Requests
    echo json_encode(['status' => 'error', 'message' => 'Terlalu banyak permintaan. Coba lagi nanti.']);
    exit();
}

file_put_contents($rateFile, json_encode($rateData));

// ===== POST: Terima data sensor =====
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $suhu_udara = filter_input(INPUT_POST, 'suhu_udara', FILTER_VALIDATE_FLOAT);
    $kelembapan = filter_input(INPUT_POST, 'kelembapan', FILTER_VALIDATE_FLOAT);
    $suhu_air = filter_input(INPUT_POST, 'suhu_air', FILTER_VALIDATE_FLOAT);
    $tds = filter_input(INPUT_POST, 'tds', FILTER_VALIDATE_FLOAT);
    $ph = filter_input(INPUT_POST, 'ph', FILTER_VALIDATE_FLOAT);
    $timestamp = $_POST['timestamp'] ?? date('Y-m-d H:i:s');

    if (!isValidDateTime($timestamp)) $timestamp = date('Y-m-d H:i:s');

    $status = "gagal";
    $response = [];

    // Validasi nilai sensor
    if (
        $suhu_udara !== false && $kelembapan !== false && $suhu_air !== false &&
        $tds !== false && $ph !== false &&
        $suhu_udara >= -50 && $suhu_udara <= 100 &&
        $kelembapan >= 0 && $kelembapan <= 100 &&
        $suhu_air >= -50 && $suhu_air <= 100 &&
        $tds >= 0 && $tds <= 5000 &&
        $ph >= 0 && $ph <= 14
    ) {
        try {
            $stmt = $pdo->prepare("INSERT INTO sensor_data (suhu_udara, kelembapan, suhu_air, tds, ph, waktu) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$suhu_udara, $kelembapan, $suhu_air, $tds, $ph, $timestamp]);
            $status = "berhasil";
            $response = ["status" => "success", "message" => "Data berhasil disimpan"];
        } catch (Exception $e) {
            $response = ["status" => "error", "message" => "Gagal menyimpan data: " . $e->getMessage()];
        }
    } else {
        $response = ["status" => "error", "message" => "Data tidak lengkap atau tidak valid"];
    }

    // Logging ke tabel log_pengiriman
    try {
        $logStmt = $pdo->prepare("INSERT INTO log_pengiriman (suhu_udara, kelembapan, suhu_air, tds, ph, waktu, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $logStmt->execute([
            $suhu_udara ?? 0, $kelembapan ?? 0, $suhu_air ?? 0,
            $tds ?? 0, $ph ?? 0, $timestamp, $status
        ]);
    } catch (Exception $e) {
        error_log("Log error: " . $e->getMessage());
    }

    echo json_encode($response);
    exit();
}

// ===== GET: Ambil data terbaru =====
if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $cachedData = getCache('latest_sensor_data');
    if ($cachedData !== false) {
        echo json_encode($cachedData);
        exit();
    }

    try {
        $stmt = $pdo->query("SELECT * FROM sensor_data ORDER BY id DESC LIMIT 4");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($rows) {
            $data = array_reverse(array_map(function($row) {
                return [
                    'id' => (int)$row['id'],
                    'suhu' => floatval($row['suhu_udara']),
                    'kelembapan' => floatval($row['kelembapan']),
                    'suhuAir' => floatval($row['suhu_air']),
                    'tds' => floatval($row['tds']),
                    'ph' => floatval($row['ph']),
                    'timestamp' => $row['waktu']
                ];
            }, $rows));

            echo json_encode($data);
        } else {
            echo json_encode(['status' => 'empty', 'message' => 'Tabel kosong']);
        }


    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengambil data: ' . $e->getMessage()]);
    }
    exit();
}

// ===== Method lain tidak diizinkan =====
http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Metode tidak diizinkan']);
exit();
