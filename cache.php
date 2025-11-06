<?php
// === File: cache.php ===

// Waktu hidup cache default (TTL) dalam detik
define('CACHE_TTL', 60); // bisa diubah sesuai kebutuhan

// Direktori cache
$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    mkdir($cacheDir, 0777, true); // buat folder cache jika belum ada
}

// Fungsi untuk mendapatkan data dari cache
function getCache($cacheKey, $ttl = CACHE_TTL) {
    global $cacheDir;
    $cacheFile = $cacheDir . '/' . $cacheKey . '.json';

    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $ttl) {
        $content = file_get_contents($cacheFile);
        if ($content !== false) {
            return json_decode($content, true);
        }
    }
    return false; // Tidak ada atau expired
}

// Fungsi untuk menyimpan data ke dalam cache
function setCache($cacheKey, $data) {
    global $cacheDir;
    $cacheFile = $cacheDir . '/' . $cacheKey . '.json';
    $written = file_put_contents($cacheFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    if ($written === false) {
        error_log("Gagal menulis cache: $cacheFile");
    }
}
?>
