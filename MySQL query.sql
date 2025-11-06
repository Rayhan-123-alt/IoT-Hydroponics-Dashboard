-- Membuat database jika belum ada
CREATE DATABASE IF NOT EXISTS sensor_data_db;

-- Gunakan database tersebut
USE sensor_data_db;

-- Membuat tabel sensor_data
CREATE TABLE IF NOT EXISTS sensor_data (
    id INT AUTO_INCREMENT PRIMARY KEY,                     -- ID auto increment
    suhu_udara FLOAT NOT NULL,                             -- Suhu udara (°C)
    kelembapan FLOAT NOT NULL,                             -- Kelembapan udara (%)
    suhu_air FLOAT NOT NULL,                               -- Suhu air (°C)
    tds FLOAT NOT NULL,                                    -- TDS (ppm)
    ph FLOAT NOT NULL,                                     -- pH (0-14)
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,     -- Timestamp penyimpanan data
    CONSTRAINT suhu_udara_check CHECK (suhu_udara >= -50 AND suhu_udara <= 100),
    CONSTRAINT kelembapan_check CHECK (kelembapan >= 0 AND kelembapan <= 100),
    CONSTRAINT suhu_air_check CHECK (suhu_air >= -50 AND suhu_air <= 100),
    CONSTRAINT tds_check CHECK (tds >= 0 AND tds <= 5000),
    CONSTRAINT ph_check CHECK (ph >= 0 AND ph <= 14)
);

-- Membuat tabel log_pengiriman
CREATE TABLE IF NOT EXISTS log_pengiriman (
    id INT AUTO_INCREMENT PRIMARY KEY,                     -- ID log
    suhu_udara FLOAT NOT NULL,                             -- Suhu udara
    kelembapan FLOAT NOT NULL,                             -- Kelembapan
    suhu_air FLOAT NOT NULL,                               -- Suhu air
    tds FLOAT NOT NULL,                                    -- TDS
    ph FLOAT NOT NULL,                                     -- pH
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,     -- Timestamp pengiriman
    status ENUM('berhasil', 'gagal') NOT NULL,             -- Status pengiriman
    CONSTRAINT status_check CHECK (status IN ('berhasil', 'gagal')),
    CONSTRAINT log_ph_check CHECK (ph >= 0 AND ph <= 14),
    CONSTRAINT log_tds_check CHECK (tds >= 0 AND tds <= 5000)
);

-- Membuat tabel cache_data (opsional)
CREATE TABLE IF NOT EXISTS cache_data (
    id INT AUTO_INCREMENT PRIMARY KEY,                     -- ID cache
    data_cache TEXT,                                       -- Isi cache
    waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP      -- Timestamp penyimpanan
);
