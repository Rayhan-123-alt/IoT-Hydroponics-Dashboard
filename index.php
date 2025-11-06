<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Monitoring Sensor Hidroponik</title>

  <!-- Font & Icon -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Poppins', sans-serif;
      background-color: #eef3f8;
      color: #2d3748;
      min-height: 100vh;
      padding: 30px 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    h1 {
      font-weight: 600;
      color: #1a365d;
      margin-bottom: 20px;
      font-size: 2rem;
      text-align: center;
    }

    .notification {
      background-color: #fffbea;
      color: #b7791f;
      border-left: 6px solid #f6ad55;
      padding: 12px 18px;
      margin: 20px auto;
      max-width: 900px;
      border-radius: 10px;
      font-weight: 500;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
      display: none;
      text-align: left;
    }

    .container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
      gap: 25px;
      width: 100%;
      max-width: 1200px;
      margin-top: 10px;
    }

    .card {
      background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
      border-radius: 16px;
      padding: 22px 20px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-4px);
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    }

    .card h2 {
      font-size: 1.2rem;
      color: #2c5282;
      margin-bottom: 8px;
    }

    .card p {
      font-size: 2rem;
      font-weight: 600;
      color: #1a202c;
      margin-bottom: 10px;
      transition: transform 0.3s ease, color 0.3s ease;
    }

    .card.animate p {
      transform: scale(1.15);
      color: #3182ce;
    }

    .chart-box {
      background: #ffffff;
      border-radius: 12px;
      box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.05);
      padding: 10px;
    }

    .chart-box canvas {
      width: 100% !important;
      height: 200px !important;
    }

    footer {
      margin-top: 40px;
      text-align: center;
      color: #718096;
      font-size: 0.9rem;
    }

    .btn-download {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background-color: #2b6cb0;
      color: #fff;
      padding: 10px 18px;
      border-radius: 8px;
      text-decoration: none;
      font-weight: 500;
      transition: background-color 0.3s ease, transform 0.2s ease;
    }

    .btn-download:hover {
      background-color: #2c5282;
      transform: translateY(-2px);
    }

    .btn-download i {
      font-size: 1rem;
    }

    /* SweetAlert2 */
    .swal2-popup {
      border-radius: 15px !important;
      padding: 25px !important;
    }

    .swal2-title {
      font-size: 1.3rem !important;
      font-weight: 600 !important;
      color: #e53e3e !important;
    }

    .swal2-html-container {
      font-size: 1rem !important;
      color: #2d3748 !important;
    }

    @media (max-width: 600px) {
      h1 {
        font-size: 1.5rem;
      }

      .card p {
        font-size: 1.5rem;
      }

      .chart-box canvas {
        height: 160px !important;
      }
    }
  </style>
</head>

<body>
  <h1><i class="bi bi-bar-chart-fill"></i> Dashboard Monitoring ESP32</h1>

  <div class="notification" id="notification"></div>

  <div class="container">
    <div class="card">
      <h2><i class="bi bi-thermometer-half"></i> Suhu Udara</h2>
      <p id="suhuValue">--</p>
      <div class="chart-box"><canvas id="chartSuhu"></canvas></div>
    </div>

    <div class="card">
      <h2><i class="bi bi-droplet"></i> Kelembapan</h2>
      <p id="kelembapanValue">--</p>
      <div class="chart-box"><canvas id="chartKelembapan"></canvas></div>
    </div>

    <div class="card">
      <h2><i class="bi bi-water"></i> Suhu Air</h2>
      <p id="suhuAirValue">--</p>
      <div class="chart-box"><canvas id="chartSuhuAir"></canvas></div>
    </div>

    <div class="card">
      <h2><i class="bi bi-cup-straw"></i> TDS</h2>
      <p id="tdsValue">--</p>
      <div class="chart-box"><canvas id="chartTDS"></canvas></div>
    </div>

    <div class="card">
      <h2><i class="bi bi-bezier2"></i> pH</h2>
      <p id="phValue">--</p>
      <div class="chart-box"><canvas id="chartPH"></canvas></div>
    </div>
  </div>

  <footer>
    <p>Terakhir diperbarui: <span id="lastUpdated">--</span></p>
    <a href="download.php" class="btn-download"><i class="bi bi-download"></i> Download Data (CSV)</a>
  </footer>

  <!-- SweetAlert -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Script utama -->
  <script src="script.js"></script>
</body>
</html>
