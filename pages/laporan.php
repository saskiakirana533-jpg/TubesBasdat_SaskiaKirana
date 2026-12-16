<?php
$pdo = getDB();

$fPeriode = (int)($_GET['periode'] ?? 0);
$fTahun   = (int)($_GET['tahun'] ?? 0);
$fProdi   = (int)($_GET['prodi'] ?? 0);
$export   = $_GET['export'] ?? '';

$prodiList   = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();
$periodeList = $pdo->query("SELECT pa.*, ps.nama_prodi, ps.jenjang FROM periode_akreditasi pa JOIN program_studi ps ON ps.id_prodi = pa.id_prodi ORDER BY pa.id_periode DESC")->fetchAll();
$tahunList   = $pdo->query("SELECT DISTINCT tahun_terbit AS th FROM publikasi UNION SELECT DISTINCT tahun_pelaksanaan AS th FROM penelitian ORDER BY th DESC")->fetchAll(PDO::FETCH_COLUMN);

// Jika periode akreditasi dipilih dan prodi belum dipilih, ambil prodi dari periode tsb untuk konteks header
$periodeInfo = null;
if ($fPeriode > 0) {
    $stPer = $pdo->prepare("SELECT pa.*, ps.nama_prodi, ps.jenjang FROM periode_akreditasi pa JOIN program_studi ps ON ps.id_prodi = pa.id_prodi WHERE pa.id_periode = ?");
    $stPer->execute([$fPeriode]);
    $periodeInfo = $stPer->fetch();
}

// ============================================================================
// LAPORAN 1: Rekapitulasi dosen berdasarkan jabatan fungsional & jenjang pendidikan (JOIN + COUNT + GROUP BY)
// ============================================================================
$w1 = ['1=1']; $p1 = [];
if ($fProdi > 0) { $w1[] = "d.id_prodi = ?"; $p1[] = $fProdi; }
$ws1 = implode(' AND ', $w1);
$stLap1 = $pdo->prepare("
    SELECT
      jf.nama_jabfung AS jabatan_fungsional,
      COALESCE(rp_max.jenjang_tertinggi, '-') AS jenjang_pendidikan,
      ps.nama_prodi,
      ps.jenjang AS jenjang_prodi,
      COUNT(DISTINCT d.nidn) AS jumlah_dosen
    FROM dosen d
    JOIN program_studi ps ON ps.id_prodi = d.id_prodi
    JOIN riwayat_jabatan_fungsional rjf ON rjf.nidn = d.nidn
    JOIN jabatan_fungsional jf ON jf.id_jabfung = rjf.id_jabfung
    JOIN (
      SELECT nidn, MAX(tmt_jabatan) AS max_tmt
      FROM riwayat_jabatan_fungsional
      GROUP BY nidn
    ) latest_jf ON latest_jf.nidn = rjf.nidn AND latest_jf.max_tmt = rjf.tmt_jabatan
    LEFT JOIN (
      SELECT nidn,
             CASE
               WHEN MAX(CASE WHEN jenjang='S3' THEN 3 WHEN jenjang='S2' THEN 2 ELSE 1 END) = 3 THEN 'S3'
               WHEN MAX(CASE WHEN jenjang='S3' THEN 3 WHEN jenjang='S2' THEN 2 ELSE 1 END) = 2 THEN 'S2'
               ELSE 'S1'
             END AS jenjang_tertinggi
      FROM riwayat_pendidikan
      GROUP BY nidn
    ) rp_max ON rp_max.nidn = d.nidn
    WHERE $ws1
    GROUP BY jf.nama_jabfung, jf.angka_kredit_min, jenjang_pendidikan, ps.nama_prodi, ps.jenjang
    ORDER BY jf.angka_kredit_min DESC, ps.nama_prodi
");
$stLap1->execute($p1);
$lap1 = $stLap1->fetchAll();

// ============================================================================
// LAPORAN 2: Rekapitulasi jumlah bimbingan tugas akhir per dosen (JOIN + COUNT + SUM + GROUP BY)
// ============================================================================
$w2 = ['1=1']; $p2 = [];
if ($fProdi > 0) { $w2[] = "d.id_prodi = ?"; $p2[] = $fProdi; }
$ws2 = implode(' AND ', $w2);
$stLap2 = $pdo->prepare("
    SELECT
      d.nidn,
      d.nama_dosen,
      ps.jenjang AS jenjang_prodi,
      ps.nama_prodi,
      COUNT(pta.id_tugas_akhir) AS total_bimbingan,
      SUM(CASE WHEN pta.peran_pembimbing = 'Pembimbing 1' THEN 1 ELSE 0 END) AS pembimbing_1,
      SUM(CASE WHEN pta.peran_pembimbing = 'Pembimbing 2' THEN 1 ELSE 0 END) AS pembimbing_2,
      SUM(CASE WHEN ta.status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM dosen d
    JOIN program_studi ps ON ps.id_prodi = d.id_prodi
    LEFT JOIN pembimbing_tugas_akhir pta ON pta.nidn = d.nidn
    LEFT JOIN tugas_akhir ta ON ta.id_tugas_akhir = pta.id_tugas_akhir
    WHERE $ws2
    GROUP BY d.nidn, d.nama_dosen, ps.jenjang, ps.nama_prodi
    ORDER BY total_bimbingan DESC, d.nama_dosen ASC
");
$stLap2->execute($p2);
$lap2 = $stLap2->fetchAll();

// ============================================================================
// LAPORAN 3: Rekapitulasi publikasi per tahun berdasarkan peringkat media (JOIN + COUNT + GROUP BY)
// ============================================================================
$w3 = ['1=1']; $p3 = [];
if ($fTahun > 0) { $w3[] = "pub.tahun_terbit = ?"; $p3[] = $fTahun; }
if ($fProdi > 0) { $w3[] = "d.id_prodi = ?"; $p3[] = $fProdi; }
$ws3 = implode(' AND ', $w3);
$stLap3 = $pdo->prepare("
    SELECT
      pub.tahun_terbit,
      mp.jenis_media,
      mp.peringkat_indeks,
      COUNT(DISTINCT pub.id_publikasi) AS jumlah_publikasi
    FROM publikasi pub
    JOIN media_publikasi mp ON mp.id_media = pub.id_media
    LEFT JOIN penulis_publikasi pp ON pp.id_publikasi = pub.id_publikasi
    LEFT JOIN dosen d ON d.nidn = pp.nidn
    WHERE $ws3
    GROUP BY pub.tahun_terbit, mp.jenis_media, mp.peringkat_indeks
    ORDER BY pub.tahun_terbit DESC, jumlah_publikasi DESC
");
$stLap3->execute($p3);
$lap3 = $stLap3->fetchAll();

// ============================================================================
// LAPORAN 4: Rekapitulasi penelitian dan dana berdasarkan sumber dana (JOIN + COUNT + SUM + AVG + GROUP BY)
// ============================================================================
$w4 = ['1=1']; $p4 = [];
if ($fTahun > 0) { $w4[] = "pen.tahun_pelaksanaan = ?"; $p4[] = $fTahun; }
if ($fProdi > 0) {
    $w4[] = "EXISTS (SELECT 1 FROM anggota_penelitian ap JOIN dosen d ON d.nidn = ap.nidn WHERE ap.id_penelitian = pen.id_penelitian AND d.id_prodi = ?)";
    $p4[] = $fProdi;
}
$ws4 = implode(' AND ', $w4);
$stLap4 = $pdo->prepare("
    SELECT
      sd.nama_sumber,
      sd.kategori,
      COUNT(pen.id_penelitian) AS jumlah_penelitian,
      COALESCE(SUM(pen.besar_dana), 0) AS total_dana,
      COALESCE(AVG(pen.besar_dana), 0) AS rata_dana
    FROM sumber_dana sd
    LEFT JOIN penelitian pen ON pen.id_sumber_dana = sd.id_sumber_dana AND ($ws4)
    GROUP BY sd.id_sumber_dana, sd.nama_sumber, sd.kategori
    ORDER BY total_dana DESC
");
$stLap4->execute($p4);
$lap4 = $stLap4->fetchAll();

// Export Excel (.xls HTML format agar rapi dan langsung terbuka di Microsoft Excel)
if ($export === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="Laporan_Akreditasi_SIMPATI_UPI_' . date('Ymd') . '.xls"');
    echo "\xEF\xBB\xBF";
    echo "<html><head><meta charset='UTF-8'></head><body>";
    echo "<h2>LAPORAN REKAPITULASI AKREDITASI - SIMPATI UPI</h2>";
    echo "<p>Tanggal Cetak: " . date('d-m-Y H:i') . "</p>";

    echo "<h3>1. Rekapitulasi Dosen Berdasarkan Jabatan Fungsional & Jenjang Pendidikan</h3>";
    echo "<table border='1'><tr><th>Jabatan Fungsional</th><th>Jenjang Pendidikan</th><th>Program Studi</th><th>Jumlah Dosen</th></tr>";
    foreach ($lap1 as $r) {
        echo "<tr><td>" . e($r['jabatan_fungsional']) . "</td><td>" . e($r['jenjang_pendidikan']) . "</td><td>" . e($r['jenjang_prodi'] . ' ' . $r['nama_prodi']) . "</td><td>" . (int)$r['jumlah_dosen'] . "</td></tr>";
    }
    echo "</table><br>";

    echo "<h3>2. Rekapitulasi Jumlah Bimbingan Tugas Akhir per Dosen</h3>";
    echo "<table border='1'><tr><th>NIDN</th><th>Nama Dosen</th><th>Program Studi</th><th>Pembimbing 1</th><th>Pembimbing 2</th><th>Selesai</th><th>Total Bimbingan</th></tr>";
    foreach ($lap2 as $r) {
        echo "<tr><td>'" . e($r['nidn']) . "</td><td>" . e($r['nama_dosen']) . "</td><td>" . e($r['jenjang_prodi'] . ' ' . $r['nama_prodi']) . "</td><td>" . (int)$r['pembimbing_1'] . "</td><td>" . (int)$r['pembimbing_2'] . "</td><td>" . (int)$r['selesai'] . "</td><td>" . (int)$r['total_bimbingan'] . "</td></tr>";
    }
    echo "</table><br>";

    echo "<h3>3. Rekapitulasi Publikasi per Tahun Berdasarkan Peringkat Media</h3>";
    echo "<table border='1'><tr><th>Tahun Terbit</th><th>Jenis Media</th><th>Peringkat Indeks</th><th>Jumlah Publikasi</th></tr>";
    foreach ($lap3 as $r) {
        echo "<tr><td>" . e($r['tahun_terbit']) . "</td><td>" . e($r['jenis_media']) . "</td><td>" . e($r['peringkat_indeks']) . "</td><td>" . (int)$r['jumlah_publikasi'] . "</td></tr>";
    }
    echo "</table><br>";

    echo "<h3>4. Rekapitulasi Penelitian dan Dana Berdasarkan Sumber Dana</h3>";
    echo "<table border='1'><tr><th>Sumber Dana</th><th>Kategori</th><th>Jumlah Penelitian</th><th>Total Dana (Rp)</th><th>Rata-rata Dana (Rp)</th></tr>";
    foreach ($lap4 as $r) {
        echo "<tr><td>" . e($r['nama_sumber']) . "</td><td>" . e($r['kategori']) . "</td><td>" . (int)$r['jumlah_penelitian'] . "</td><td>" . (float)$r['total_dana'] . "</td><td>" . round((float)$r['rata_dana'], 2) . "</td></tr>";
    }
    echo "</table></body></html>";
    exit;
}

renderHeader('Laporan dan Rekapitulasi', [['label' => 'Pengaturan'], ['label' => 'Laporan dan Rekapitulasi']], 'laporan');
?>

<div class="print-header">
  <h2 style="margin:0;color:var(--navy);">UNIVERSITAS PENDIDIKAN INDONESIA &bull; FPMIPA</h2>
  <h3 style="margin:4px 0 0;color:var(--primary);">LAPORAN REKAPITULASI DATA DOSEN &amp; KINERJA TRI DHARMA (SIMPATI UPI)</h3>
  <p style="margin:4px 0 0;font-size:12.5px;color:var(--text-secondary);">
    Periode Akreditasi: <?= e($periodeInfo['nama_periode'] ?? 'Semua Periode') ?> &bull;
    Tahun: <?= $fTahun > 0 ? $fTahun : 'Semua Tahun' ?> &bull;
    Dicetak: <?= formatDateId(date('Y-m-d')) ?>
  </p>
</div>

<div class="page-header">
  <div>
    <h1 class="page-title">Laporan dan Rekapitulasi Akreditasi</h1>
    <p class="page-subtitle">Laporan resmi untuk pimpinan program studi dan tim mutu berbasis query SQL JOIN dan fungsi agregat.</p>
  </div>
  <div class="page-actions">
    <a href="index.php?<?= e(http_build_query(array_merge($_GET, ['page' => 'laporan', 'export' => 'excel']))) ?>" class="btn btn-success">
      <i data-lucide="file-spreadsheet"></i> Export Excel
    </a>
    <button type="button" class="btn btn-primary" onclick="window.print()">
      <i data-lucide="file-down"></i> Export PDF / Cetak
    </button>
    <button type="button" class="btn btn-outline" onclick="window.print()">
      <i data-lucide="printer"></i> Cetak Laporan
    </button>
  </div>
</div>

<!-- Filter Bar -->
<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="laporan">
  <select name="periode" class="form-select">
    <option value="">Semua Periode Akreditasi</option>
    <?php foreach ($periodeList as $pr): ?>
      <option value="<?= $pr['id_periode'] ?>" <?= $fPeriode === (int)$pr['id_periode'] ? 'selected' : '' ?>>
        <?= e($pr['nama_periode']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="tahun" class="form-select">
    <option value="">Semua Tahun</option>
    <?php foreach ($tahunList as $th): ?>
      <option value="<?= $th ?>" <?= $fTahun === (int)$th ? 'selected' : '' ?>><?= $th ?></option>
    <?php endforeach; ?>
  </select>
  <select name="prodi" class="form-select">
    <option value="">Semua Program Studi</option>
    <?php foreach ($prodiList as $ps): ?>
      <option value="<?= $ps['id_prodi'] ?>" <?= $fProdi === (int)$ps['id_prodi'] ? 'selected' : '' ?>>
        <?= e($ps['jenjang'] . ' ' . $ps['nama_prodi']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="filter"></i> Terapkan Filter</button>
  <a href="index.php?page=laporan" class="btn btn-outline">Reset</a>
</form>

<!-- Grafik Ringkasan Laporan -->
<div class="charts-grid">
  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Grafik Bimbingan Tugas Akhir per Dosen</h3></div>
    <div class="card-body"><div class="chart-box"><canvas id="chartLapBimbingan"></canvas></div></div>
  </div>
  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Grafik Total Dana Penelitian per Sumber Dana</h3></div>
    <div class="card-body"><div class="chart-box"><canvas id="chartLapDana"></canvas></div></div>
  </div>
</div>

<!-- LAPORAN 1 -->
<div class="card" style="margin-top:20px;">
  <div class="card-header">
    <h3 class="card-title">1. Rekapitulasi Dosen Berdasarkan Jabatan Fungsional dan Jenjang Pendidikan</h3>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Jabatan Fungsional</th><th>Jenjang Pendidikan</th><th>Program Studi</th><th>Jumlah Dosen</th></tr></thead>
      <tbody>
        <?php foreach ($lap1 as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><span class="badge <?= str_contains($r['jabatan_fungsional'], 'Guru Besar') ? 'badge-gold' : 'badge-primary' ?>"><?= e($r['jabatan_fungsional']) ?></span></td>
            <td><span class="badge badge-neutral"><?= e($r['jenjang_pendidikan']) ?></span></td>
            <td><?= e($r['jenjang_prodi'] . ' ' . $r['nama_prodi']) ?></td>
            <td><strong><?= (int)$r['jumlah_dosen'] ?></strong> dosen</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- LAPORAN 2 -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">2. Rekapitulasi Jumlah Bimbingan Tugas Akhir per Dosen</h3>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>NIDN</th><th>Nama Dosen</th><th>Program Studi</th><th>Pembimbing 1</th><th>Pembimbing 2</th><th>Selesai</th><th>Total Bimbingan</th></tr></thead>
      <tbody>
        <?php foreach ($lap2 as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><code><?= e($r['nidn']) ?></code></td>
            <td><strong><?= e($r['nama_dosen']) ?></strong></td>
            <td><?= e($r['jenjang_prodi'] . ' ' . $r['nama_prodi']) ?></td>
            <td><?= (int)$r['pembimbing_1'] ?></td>
            <td><?= (int)$r['pembimbing_2'] ?></td>
            <td><span class="badge badge-success"><?= (int)$r['selesai'] ?></span></td>
            <td><span class="badge badge-primary"><?= (int)$r['total_bimbingan'] ?> mahasiswa</span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- LAPORAN 3 -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">3. Rekapitulasi Publikasi per Tahun Berdasarkan Peringkat Media</h3>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Tahun Terbit</th><th>Jenis Media</th><th>Peringkat Indeks</th><th>Jumlah Publikasi</th></tr></thead>
      <tbody>
        <?php foreach ($lap3 as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['tahun_terbit']) ?></strong></td>
            <td><span class="badge badge-info"><?= e($r['jenis_media']) ?></span></td>
            <td><span class="badge <?= str_contains($r['peringkat_indeks'], 'Scopus') ? 'badge-gold' : 'badge-primary' ?>"><?= e($r['peringkat_indeks']) ?></span></td>
            <td><strong><?= (int)$r['jumlah_publikasi'] ?></strong> publikasi</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- LAPORAN 4 -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">4. Rekapitulasi Penelitian dan Dana Berdasarkan Sumber Dana</h3>
  </div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Sumber Dana</th><th>Kategori</th><th>Jumlah Penelitian</th><th>Total Dana</th><th>Rata-rata Dana</th></tr></thead>
      <tbody>
        <?php foreach ($lap4 as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['nama_sumber']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= e($r['kategori']) ?></span></td>
            <td><?= (int)$r['jumlah_penelitian'] ?> judul</td>
            <td><strong><?= formatRupiah($r['total_dana']) ?></strong></td>
            <td><?= formatRupiah($r['rata_dana']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  new Chart(document.getElementById('chartLapBimbingan'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_map(fn($r) => mb_strimwidth(explode(',', $r['nama_dosen'])[0], 0, 20, '..'), $lap2)) ?>,
      datasets: [
        { label: 'Pembimbing 1', data: <?= json_encode(array_map('intval', array_column($lap2, 'pembimbing_1'))) ?>, backgroundColor: '#172554' },
        { label: 'Pembimbing 2', data: <?= json_encode(array_map('intval', array_column($lap2, 'pembimbing_2'))) ?>, backgroundColor: '#F5B942' }
      ]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } } }
  });

  new Chart(document.getElementById('chartLapDana'), {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_map(fn($r) => mb_strimwidth($r['nama_sumber'], 0, 26, '..'), $lap4)) ?>,
      datasets: [{
        label: 'Total Dana (Rp)',
        data: <?= json_encode(array_map('floatval', array_column($lap4, 'total_dana'))) ?>,
        backgroundColor: '#1D4ED8',
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } }
    }
  });
});
</script>

<?php renderFooter(); ?>
