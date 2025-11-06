<?php
// === File: download.php ===
require 'db_config.php';

// Set timezone default
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Ambil dan sanitasi input tanggal
    $startDate = htmlspecialchars(trim($_POST['start_date'] ?? ''), ENT_QUOTES, 'UTF-8');
    $endDate   = htmlspecialchars(trim($_POST['end_date'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (!$startDate || !$endDate) {
        die("Tanggal tidak valid.");
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="historis_data_filtered.csv"');

    $output = fopen('php://output', 'w');

    // Tambahkan BOM agar Excel membaca UTF-8 dengan benar
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Header kolom
    fputcsv($output, ['Timestamp', 'Suhu Udara (°C)', 'Kelembapan (%)', 'Suhu Air (°C)', 'TDS (ppm)', 'pH']);

    $whereClause = '';
    $params = [];

    if ($startDate && $endDate) {
        $whereClause = 'WHERE waktu BETWEEN ? AND ?';
        $params = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT waktu, suhu_udara, kelembapan, suhu_air, tds, ph 
             FROM sensor_data 
             $whereClause 
             ORDER BY id DESC 
             LIMIT 1000"
        );
        $stmt->execute($params);

        $dataFound = false;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($output, [
                $row['waktu'],
                number_format((float)$row['suhu_udara'], 2),
                number_format((float)$row['kelembapan'], 2),
                number_format((float)$row['suhu_air'], 2),
                number_format((float)$row['tds'], 2),
                number_format((float)$row['ph'], 2)
            ]);
            $dataFound = true;
        }

        if (!$dataFound) {
            fputcsv($output, ['Tidak ada data ditemukan pada rentang tanggal tersebut.']);
        }

    } catch (PDOException $e) {
        fputcsv($output, ['Terjadi kesalahan: ' . $e->getMessage()]);
    }

    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Export Data CSV dengan Filter Tanggal</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .container {
            background: #fff;
            padding: 30px 40px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 420px;
        }

        h2 {
            text-align: center;
            color: #1a202c;
            margin-bottom: 25px;
            font-weight: 600;
        }

        form {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #2d3748;
        }

        input[type="date"] {
            padding: 10px 14px;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 18px;
            transition: all 0.2s ease;
        }

        input[type="date"]:focus {
            border-color: #3182ce;
            outline: none;
            box-shadow: 0 0 0 2px rgba(49, 130, 206, 0.2);
        }

        button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: #2b6cb0;
            color: #fff;
            border: none;
            padding: 12px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 15px;
            transition: background 0.3s ease, transform 0.2s ease;
        }

        button:hover {
            background-color: #2c5282;
            transform: translateY(-2px);
        }

        button svg {
            width: 18px;
            height: 18px;
            fill: #fff;
        }

        @media (max-width: 480px) {
            .container {
                padding: 25px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Export Data CSV dengan Filter Tanggal</h2>
        <form method="POST">
            <label for="start_date">Tanggal Mulai:</label>
            <input type="date" name="start_date" id="start_date" required>

            <label for="end_date">Tanggal Akhir:</label>
            <input type="date" name="end_date" id="end_date" required>

            <button type="submit">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M480 352h-96v-96H128v96H32l224 160L480 352zM480 0H32C14.3 0 0 14.3 0 32v288h96V64h320v256h96V32c0-17.7-14.3-32-32-32z"/>
                </svg>
                Download CSV
            </button>
        </form>
    </div>
</body>
</html>
