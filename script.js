const fetchInterval = 3000;

let lastDataId = 0;
let charts = {};
let dataHistory = {
  suhu: [],
  kelembapan: [],
  suhuAir: [],
  tds: [],
  ph: [],
  waktu: []
};

let lastAlertState = {
  suhu: false,
  kelembapan: false,
  suhuAir: false,
  tds: false,
  ph: false
};

let alertActive = false;
let activeAlerts = new Set();

function initCharts() {
  const chartConfigs = [
    { id: 'chartSuhu', label: 'Suhu Udara (°C)', borderColor: '#2980b9', bg: 'rgba(41, 128, 185, 0.1)', key: 'suhu' },
    { id: 'chartKelembapan', label: 'Kelembapan (%)', borderColor: '#f39c12', bg: 'rgba(243, 156, 18, 0.1)', key: 'kelembapan' },
    { id: 'chartSuhuAir', label: 'Suhu Air (°C)', borderColor: '#e74c3c', bg: 'rgba(231, 76, 60, 0.1)', key: 'suhuAir' },
    { id: 'chartTDS', label: 'TDS (ppm)', borderColor: '#27ae60', bg: 'rgba(39, 174, 96, 0.1)', key: 'tds' },
    { id: 'chartPH', label: 'pH', borderColor: '#8e44ad', bg: 'rgba(142, 68, 173, 0.1)', key: 'ph' }
  ];

  chartConfigs.forEach(config => {
    const ctx = document.getElementById(config.id).getContext('2d');
    charts[config.key] = new Chart(ctx, {
      type: 'line',
      data: {
        labels: [],
        datasets: [{
          label: config.label,
          borderColor: config.borderColor,
          backgroundColor: config.bg,
          data: [],
          tension: 0.4
        }]
      },
      options: {
        responsive: true,
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  });
}

function updateValue(id, newValue) {
  const el = document.getElementById(id);
  if (el && el.textContent !== newValue.toString()) {
    el.textContent = newValue;
    el.parentElement.classList.add('animate');
    setTimeout(() => {
      el.parentElement.classList.remove('animate');
    }, 600);
  }
}

function updateChartData(sensorKey, value) {
  dataHistory[sensorKey].push(value);
  if (dataHistory[sensorKey].length > 10) dataHistory[sensorKey].shift();
  charts[sensorKey].data.datasets[0].data = dataHistory[sensorKey];
}

function updateChartLabels(timestamp) {
  dataHistory.waktu.push(timestamp);
  if (dataHistory.waktu.length > 10) dataHistory.waktu.shift();
  Object.values(charts).forEach(chart => {
    chart.data.labels = [...dataHistory.waktu];
    chart.update();
  });
}

function showOrUpdateSwal() {
  if (activeAlerts.size === 0) {
    if (alertActive) {
      Swal.close();
      alertActive = false;
    }
    return;
  }

  const alertList = Array.from(activeAlerts);
  const title = `⚠️ ${alertList.length} Parameter Tidak Normal`;
  const htmlList = alertList.map(item => `<li>${item}</li>`).join('');

  if (!alertActive) {
    alertActive = true;
    Swal.fire({
      title: title,
      html: `<ul style="text-align:left; padding-left:20px;">${htmlList}</ul>`,
      icon: 'warning',
      confirmButtonText: 'Mengerti',
      allowOutsideClick: false,
      allowEscapeKey: false
    }).then(() => {
      alertActive = false;
      activeAlerts.clear();
    });
  } else {
    Swal.update({
      title: title,
      html: `<ul style="text-align:left; padding-left:20px;">${htmlList}</ul>`
    });
  }
}

function checkAlerts(data) {
  const abnormalState = {};

  const suhu = parseFloat(data.suhu);
  const kelembapan = parseFloat(data.kelembapan);
  const suhuAir = parseFloat(data.suhuAir);
  const tds = parseFloat(data.tds);
  const ph = parseFloat(data.ph);

  abnormalState.suhu = suhu < 18 || suhu > 30;
  abnormalState.kelembapan = kelembapan < 40 || kelembapan > 80;
  abnormalState.suhuAir = suhuAir < 15 || suhuAir > 28;
  abnormalState.tds = tds < 500 || tds > 1500;
  abnormalState.ph = ph < 5.0 || ph > 7.0;

  if (abnormalState.suhu && !lastAlertState.suhu) {
    activeAlerts.add(`🌡️ Suhu Udara: ${suhu}°C (harus antara 18°C - 30°C)`);
  }
  if (abnormalState.kelembapan && !lastAlertState.kelembapan) {
    activeAlerts.add(`💧 Kelembapan: ${kelembapan}% (harus antara 40% - 80%)`);
  }
  if (abnormalState.suhuAir && !lastAlertState.suhuAir) {
    activeAlerts.add(`🌊 Suhu Air: ${suhuAir}°C (harus antara 15°C - 28°C)`);
  }
  if (abnormalState.tds && !lastAlertState.tds) {
    activeAlerts.add(`🧪 TDS: ${tds} ppm (harus antara 500 - 1500 ppm)`);
  }
  if (abnormalState.ph && !lastAlertState.ph) {
    activeAlerts.add(`⚗️ pH: ${ph} (harus antara 5.0 - 7.0)`);
  }

  Object.keys(lastAlertState).forEach(key => {
    lastAlertState[key] = abnormalState[key];
  });

  showOrUpdateSwal();
}

function fetchData() {
  fetch('data.php')
    .then(response => response.json())
    .then(data => {
      const notif = document.getElementById('notification');
      notif.style.display = 'none';
      notif.textContent = '';

      // Pastikan data berupa array dan tidak kosong
      if (!Array.isArray(data) || data.length === 0) {
        console.warn("Data kosong atau format salah:", data);
        return;
      }

      // Kosongkan riwayat sebelumnya
      Object.keys(dataHistory).forEach(k => dataHistory[k] = []);

      // Loop semua data dari database
      data.forEach(item => {
        updateChartData('suhu', parseFloat(item.suhu));
        updateChartData('kelembapan', parseFloat(item.kelembapan));
        updateChartData('suhuAir', parseFloat(item.suhuAir));
        updateChartData('tds', parseFloat(item.tds));
        updateChartData('ph', parseFloat(item.ph));
        updateChartLabels(item.timestamp);
      });

      // Ambil data terakhir untuk ditampilkan di kartu
      const last = data[data.length - 1];
      if (!last) return; // antisipasi data kosong

      updateValue('suhuValue', last.suhu);
      updateValue('kelembapanValue', last.kelembapan);
      updateValue('suhuAirValue', last.suhuAir);
      updateValue('tdsValue', last.tds);
      updateValue('phValue', last.ph);
      document.getElementById('lastUpdated').textContent = last.timestamp;

      checkAlerts(last);
    })
    .catch(error => {
      console.error("Fetch error:", error);
      const notif = document.getElementById('notification');
      notif.style.display = 'block';
      notif.textContent = '❌ Gagal mengambil data. Cek koneksi server atau sensor.';
    });
}

document.addEventListener('DOMContentLoaded', () => {
  initCharts();
  fetchData();
  setInterval(fetchData, fetchInterval);
});
