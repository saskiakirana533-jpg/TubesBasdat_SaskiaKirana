<?php
$pdo = getDB();

// Info periode aktif & pembaruan
$taAktif = $pdo->query("SELECT tahun_ajaran, semester FROM tahun_akademik ORDER BY id_ta DESC LIMIT 1")->fetch();
$periodeAktif = $pdo->query("SELECT nama_periode, lembaga_akreditasi FROM periode_akreditasi ORDER BY tahun_selesai DESC, id_periode DESC LIMIT 1")->fetch();
$lastUpdate = $pdo->query("SELECT MAX(tanggal_unggah) FROM dokumen_bukti")->fetchColumn();

// 6 Statistik utama
$statDosen      = (int)$pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
$statPenelitian = (int)$pdo->query("SELECT COUNT(*) FROM penelitian")->fetchColumn();
$statPkm        = (int)$pdo->query("SELECT COUNT(*) FROM pengabdian_masyarakat")->fetchColumn();
$statPublikasi  = (int)$pdo->query("SELECT COUNT(*) FROM publikasi")->fetchColumn();
$statHki        = (int)$pdo->query("SELECT COUNT(*) FROM hki")->fetchColumn();
$statDokVerif   = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti WHERE status_verifikasi = 'Terverifikasi'")->fetchColumn();
$statDokTotal   = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti")->fetchColumn();

// Chart 1: Jumlah penelitian berdasarkan tahun
$penelitianPerTahun = $pdo->query("
    SELECT tahun_pelaksanaan AS tahun, COUNT(*) AS total
    FROM penelitian
    GROUP BY tahun_pelaksanaan
    ORDER BY tahun_pelaksanaan ASC
")->fetchAll();

// Chart 2: Jumlah publikasi berdasarkan tahun
$publikasiPerTahun = $pdo->query("
    SELECT tahun_terbit AS tahun, COUNT(*) AS total
    FROM publikasi
    GROUP BY tahun_terbit
    ORDER BY tahun_terbit ASC
")->fetchAll();

// Chart 3: Distribusi dosen berdasarkan jabatan fungsional terakhir (pakai View!)
$distJabfung = $pdo->query("
    SELECT jabatan_fungsional_terakhir AS jabatan, COUNT(*) AS total
    FROM v_profil_lengkap_dosen
    GROUP BY jabatan_fungsional_terakhir
    ORDER BY total DESC
")->fetchAll();

// Chart 4: Grafik aktivitas Tri Dharma per dosen (pakai View v_rekap_kinerja_dosen!)
$kinerjaDosen = $pdo->query("
    SELECT nama_dosen, total_kelas, total_penelitian, total_pengabdian, total_publikasi, total_hki
    FROM v_rekap_kinerja_dosen
    ORDER BY (total_penelitian + total_publikasi + total_hki) DESC
")->fetchAll();

// Chart 5: Progress verifikasi dokumen
$dokStatusRows = $pdo->query("
    SELECT status_verifikasi, COUNT(*) AS total
    FROM dokumen_bukti
    GROUP BY status_verifikasi
")->fetchAll();
$dokStatusMap = ['Terverifikasi' => 0, 'Menunggu' => 0, 'Perlu Perbaikan' => 0];
foreach ($dokStatusRows as $ds) {
    $dokStatusMap[$ds['status_verifikasi']] = (int)$ds['total'];
}

// Aktivitas terbaru (gabungan dari dokumen_bukti, penelitian, publikasi, pengabdian)
$aktivitas = $pdo->query("
    SELECT 'Unggah Dokumen' AS tipe,
           CONCAT(d.nama_dosen, ' mengunggah ', db.jenis_dokumen, ' (', db.nama_berkas, ')') AS deskripsi,
           db.tanggal_unggah AS tanggal,
           db.status_verifikasi AS status_label
    FROM dokumen_bukti db
    JOIN dosen d ON d.nidn = db.nidn
    ORDER BY db.tanggal_unggah DESC, db.id_dokumen DESC
    LIMIT 6
")->fetchAll();

renderHeader('Dashboard', [['label' => 'Dashboard']], 'dashboard');
?>

<div class="hero-banner">
  <div>
    <h1>Selamat Datang di SIMPATI UPI</h1>
    <p>Kelola data dosen dan kinerja Tri Dharma secara terintegrasi untuk mendukung kebutuhan akreditasi program studi.</p>
    <div class="hero-meta-pills">
      <span class="hero-pill">
        <i data-lucide="calendar" style="width:14px;height:14px;"></i>
        Periode Akademik Aktif: <strong><?= e(($taAktif['tahun_ajaran'] ?? '-') . ' ' . ($taAktif['semester'] ?? '')) ?></strong>
      </span>
      <span class="hero-pill">
        <i data-lucide="shield-check" style="width:14px;height:14px;"></i>
        Periode Akreditasi: <strong><?= e($periodeAktif['nama_periode'] ?? '-') ?></strong>
      </span>
      <span class="hero-pill">
        <i data-lucide="clock" style="width:14px;height:14px;"></i>
        Pembaruan Data: <strong><?= formatDateId($lastUpdate ?: date('Y-m-d')) ?></strong>
      </span>
    </div>
  </div>
  <div class="no-print">
    <a href="index.php?page=laporan" class="btn" style="background:var(--gold);color:var(--navy);">
      <i data-lucide="bar-chart-3"></i> Lihat Laporan Akreditasi
    </a>
  </div>
</div>

<!-- 6 Kartu Statistik Utama -->
<div class="stats-grid">
  <div class="stat-card">
    <div>
      <div class="stat-label">Total Dosen</div>
      <div class="stat-value"><?= $statDosen ?></div>
      <div class="stat-desc">Dosen aktif terdaftar</div>
    </div>
    <div class="stat-icon navy"><i data-lucide="users"></i></div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-label">Total Penelitian</div>
      <div class="stat-value"><?= $statPenelitian ?></div>
      <div class="stat-desc">Judul penelitian tercatat</div>
    </div>
    <div class="stat-icon blue"><i data-lucide="microscope"></i></div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-label">Pengabdian Masyarakat</div>
      <div class="stat-value"><?= $statPkm ?></div>
      <div class="stat-desc">Kegiatan PKM terdata</div>
    </div>
    <div class="stat-icon gold"><i data-lucide="heart-handshake"></i></div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-label">Total Publikasi</div>
      <div class="stat-value"><?= $statPublikasi ?></div>
      <div class="stat-desc">Artikel jurnal &amp; prosiding</div>
    </div>
    <div class="stat-icon blue"><i data-lucide="file-text"></i></div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-label">Total HKI</div>
      <div class="stat-value"><?= $statHki ?></div>
      <div class="stat-desc">Hak cipta &amp; kekayaan intelektual</div>
    </div>
    <div class="stat-icon orange"><i data-lucide="award"></i></div>
  </div>

  <div class="stat-card">
    <div>
      <div class="stat-label">Dokumen Terverifikasi</div>
      <div class="stat-value"><?= $statDokVerif ?> <span style="font-size:14px;color:var(--text-secondary);font-weight:500;">/ <?= $statDokTotal ?></span></div>
      <div class="stat-desc">Siap bukti borang akreditasi</div>
    </div>
    <div class="stat-icon green"><i data-lucide="check-circle-2"></i></div>
  </div>
</div>

<!-- Visualisasi Data (5 Grafik Chart.js) -->
<div class="charts-grid">
  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header">
      <h3 class="card-title"><i data-lucide="trending-up" style="width:17px;height:17px;color:var(--primary);"></i> Jumlah Penelitian Berdasarkan Tahun</h3>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="chartPenelitianTahun"></canvas></div>
    </div>
  </div>

  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header">
      <h3 class="card-title"><i data-lucide="book-open-check" style="width:17px;height:17px;color:var(--primary);"></i> Jumlah Publikasi Berdasarkan Tahun</h3>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="chartPublikasiTahun"></canvas></div>
    </div>
  </div>

  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header">
      <h3 class="card-title"><i data-lucide="pie-chart" style="width:17px;height:17px;color:var(--gold);"></i> Distribusi Jabatan Fungsional</h3>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="chartJabfung"></canvas></div>
    </div>
  </div>

  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header">
      <h3 class="card-title"><i data-lucide="bar-chart-2" style="width:17px;height:17px;color:var(--primary);"></i> Aktivitas Tri Dharma per Dosen</h3>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="chartTriDharma"></canvas></div>
    </div>
  </div>

  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header">
      <h3 class="card-title"><i data-lucide="folder-check" style="width:17px;height:17px;color:var(--success);"></i> Progress Verifikasi Dokumen</h3>
    </div>
    <div class="card-body">
      <div class="chart-box"><canvas id="chartDokumen"></canvas></div>
    </div>
  </div>
</div>

<!-- Aktivitas Terbaru -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i data-lucide="activity" style="width:17px;height:17px;color:var(--primary);"></i> Aktivitas Terbaru</h3>
    <a href="index.php?page=dokumen" class="btn btn-outline btn-sm">Lihat Semua Dokumen</a>
  </div>
  <div class="card-body">
    <div class="timeline">
      <?php foreach ($aktivitas as $act): ?>
        <div class="timeline-item">
          <div class="timeline-dot"></div>
          <div style="flex:1;min-width:0;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:center;">
              <strong style="font-size:13.5px;color:var(--navy);"><?= e($act['tipe']) ?></strong>
              <div style="display:flex;align-items:center;gap:8px;">
                <?= statusBadge($act['status_label']) ?>
                <span style="font-size:12px;color:var(--text-secondary);"><?= formatDateId($act['tanggal']) ?></span>
              </div>
            </div>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:2px;"><?= e($act['deskripsi']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const penLabels = <?= json_encode(array_column($penelitianPerTahun, 'tahun')) ?>;
  const penValues = <?= json_encode(array_map('intval', array_column($penelitianPerTahun, 'total'))) ?>;

  new Chart(document.getElementById('chartPenelitianTahun'), {
    type: 'bar',
    data: {
      labels: penLabels,
      datasets: [{
        label: 'Jumlah Penelitian',
        data: penValues,
        backgroundColor: '#1D4ED8',
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  const pubLabels = <?= json_encode(array_column($publikasiPerTahun, 'tahun')) ?>;
  const pubValues = <?= json_encode(array_map('intval', array_column($publikasiPerTahun, 'total'))) ?>;

  new Chart(document.getElementById('chartPublikasiTahun'), {
    type: 'line',
    data: {
      labels: pubLabels,
      datasets: [{
        label: 'Publikasi',
        data: pubValues,
        borderColor: '#172554',
        backgroundColor: 'rgba(29, 78, 216, 0.14)',
        fill: true,
        tension: 0.3,
        pointBackgroundColor: '#F5B942',
        pointBorderColor: '#172554',
        pointRadius: 5
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('chartJabfung'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode(array_column($distJabfung, 'jabatan')) ?>,
      datasets: [{
        data: <?= json_encode(array_map('intval', array_column($distJabfung, 'total'))) ?>,
        backgroundColor: ['#172554', '#1D4ED8', '#F5B942', '#16A34A', '#64748B'],
        borderWidth: 2,
        borderColor: '#FFFFFF'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } }
    }
  });

  const dosenShortNames = <?= json_encode(array_map(function($r) {
    $parts = explode(',', $r['nama_dosen']);
    return mb_strimwidth($parts[0], 0, 18, '..');
  }, $kinerjaDosen)) ?>;

  new Chart(document.getElementById('chartTriDharma'), {
    type: 'bar',
    data: {
      labels: dosenShortNames,
      datasets: [
        { label: 'Penelitian', data: <?= json_encode(array_map('intval', array_column($kinerjaDosen, 'total_penelitian'))) ?>, backgroundColor: '#1D4ED8' },
        { label: 'PKM', data: <?= json_encode(array_map('intval', array_column($kinerjaDosen, 'total_pengabdian'))) ?>, backgroundColor: '#F5B942' },
        { label: 'Publikasi', data: <?= json_encode(array_map('intval', array_column($kinerjaDosen, 'total_publikasi'))) ?>, backgroundColor: '#172554' },
        { label: 'HKI', data: <?= json_encode(array_map('intval', array_column($kinerjaDosen, 'total_hki'))) ?>, backgroundColor: '#16A34A' }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
      scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
    }
  });

  new Chart(document.getElementById('chartDokumen'), {
    type: 'doughnut',
    data: {
      labels: ['Terverifikasi', 'Menunggu', 'Perlu Perbaikan'],
      datasets: [{
        data: [
          <?= $dokStatusMap['Terverifikasi'] ?>,
          <?= $dokStatusMap['Menunggu'] ?>,
          <?= $dokStatusMap['Perlu Perbaikan'] ?>
        ],
        backgroundColor: ['#16A34A', '#F59E0B', '#DC2626'],
        borderWidth: 2,
        borderColor: '#FFFFFF'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } }
    }
  });
});
</script>

<?php renderFooter(); ?>
