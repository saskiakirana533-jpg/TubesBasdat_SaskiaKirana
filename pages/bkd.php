<?php
$pdo = getDB();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat merekap atau mengubah BKD.');
        header('Location: index.php?page=bkd');
        exit;
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'upsert') {
            $nidn = trim($_POST['nidn']);
            $idTa = (int)$_POST['id_ta'];
            $p1 = (float)$_POST['sks_pengajaran'];
            $p2 = (float)$_POST['sks_penelitian'];
            $p3 = (float)$_POST['sks_pengabdian'];
            $p4 = (float)$_POST['sks_penunjang'];
            $stmt = $pdo->prepare("
                INSERT INTO beban_kerja_dosen (sks_pengajaran, sks_penelitian, sks_pengabdian, sks_penunjang, status_kesimpulan, nidn, id_ta)
                VALUES (?, ?, ?, ?, 'Memenuhi', ?, ?)
                ON DUPLICATE KEY UPDATE
                  sks_pengajaran = VALUES(sks_pengajaran),
                  sks_penelitian = VALUES(sks_penelitian),
                  sks_pengabdian = VALUES(sks_pengabdian),
                  sks_penunjang  = VALUES(sks_penunjang)
            ");
            $stmt->execute([$p1, $p2, $p3, $p4, $nidn, $idTa]);
            setFlash('success', 'Rekap BKD berhasil disimpan (status dihitung otomatis oleh trigger basis data).');
        } elseif ($action === 'hitung_sp') {
            $stmt = $pdo->prepare("CALL sp_hitung_bkd_dosen(?, ?)");
            $stmt->execute([trim($_POST['nidn']), (int)$_POST['id_ta']]);
            setFlash('success', 'BKD berhasil dihitung otomatis menggunakan Stored Procedure sp_hitung_bkd_dosen.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM beban_kerja_dosen WHERE id_bkd = ?")->execute([(int)$_POST['id_bkd']]);
            setFlash('success', 'Data BKD berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=bkd');
    exit;
}

$fDosen = trim($_GET['nidn'] ?? (isDosen() && !empty($user['nidn']) ? $user['nidn'] : ''));
$fTa    = (int)($_GET['ta'] ?? 0);
$hal    = (int)($_GET['hal'] ?? 1);

$where = ['1=1'];
$params = [];
if ($fDosen !== '') { $where[] = "b.nidn = ?"; $params[] = $fDosen; }
if ($fTa > 0) { $where[] = "b.id_ta = ?"; $params[] = $fTa; }
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM beban_kerja_dosen b WHERE $ws",
    "SELECT b.*, d.nama_dosen, ta.tahun_ajaran, ta.semester,
            (b.sks_pengajaran + b.sks_penelitian + b.sks_pengabdian + b.sks_penunjang) AS total_sks
     FROM beban_kerja_dosen b
     JOIN dosen d ON d.nidn = b.nidn
     JOIN tahun_akademik ta ON ta.id_ta = b.id_ta
     WHERE $ws
     ORDER BY ta.id_ta DESC, d.nama_dosen ASC",
    $params,
    $hal,
    10
);

// Data grafik distribusi beban kerja (tahun akademik terbaru / terfilter)
$chartTaId = $fTa > 0 ? $fTa : (int)$pdo->query("SELECT MAX(id_ta) FROM beban_kerja_dosen")->fetchColumn();
$stChart = $pdo->prepare("
    SELECT d.nama_dosen, b.sks_pengajaran, b.sks_penelitian, b.sks_pengabdian, b.sks_penunjang
    FROM beban_kerja_dosen b
    JOIN dosen d ON d.nidn = b.nidn
    WHERE b.id_ta = ?
    ORDER BY d.nama_dosen
");
$stChart->execute([$chartTaId]);
$chartRows = $stChart->fetchAll();

$dosenList = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();
$taList    = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id_ta DESC")->fetchAll();

renderHeader('Beban Kerja Dosen (BKD)', [['label' => 'Data Akademik'], ['label' => 'Beban Kerja Dosen']], 'bkd');
?>

<div class="print-header">
  <h2 style="margin:0;color:var(--navy);">REKAPITULASI BEBAN KERJA DOSEN (BKD) - SIMPATI UPI</h2>
  <p style="margin:4px 0 0;color:var(--text-secondary);">Program Studi Ilmu Komputer &amp; Pendidikan Ilmu Komputer FPMIPA UPI</p>
</div>

<div class="page-header">
  <div>
    <h1 class="page-title">Beban Kerja Dosen (BKD)</h1>
    <p class="page-subtitle">Rekapitulasi SKS pengajaran, penelitian, pengabdian, dan penunjang per tahun akademik (status dihitung otomatis via Trigger &amp; Stored Procedure).</p>
  </div>
  <div class="page-actions">
    <button type="button" class="btn btn-outline" onclick="window.print()"><i data-lucide="printer"></i> Cetak Laporan</button>
    <?php if (isAdmin()): ?>
      <button type="button" class="btn btn-outline" onclick="openModal('modalSpBkd')"><i data-lucide="cpu"></i> Hitung Otomatis (SP)</button>
      <button type="button" class="btn btn-primary" onclick="openModal('modalUpsertBkd')"><i data-lucide="plus"></i> Input / Update BKD</button>
    <?php endif; ?>
  </div>
</div>

<!-- Grafik Distribusi BKD -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i data-lucide="bar-chart-3" style="width:17px;height:17px;color:var(--primary);"></i> Distribusi Beban Kerja Dosen (SKS per Komponen)</h3>
  </div>
  <div class="card-body">
    <div class="chart-box"><canvas id="chartBkd"></canvas></div>
  </div>
</div>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="bkd">
  <select name="nidn" class="form-select"><option value="">Semua Dosen</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>" <?= $fDosen === $d['nidn'] ? 'selected' : '' ?>><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select>
  <select name="ta" class="form-select"><option value="">Semua Tahun Akademik</option><?php foreach ($taList as $t): ?><option value="<?= $t['id_ta'] ?>" <?= $fTa === (int)$t['id_ta'] ? 'selected' : '' ?>><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option><?php endforeach; ?></select>
  <button type="submit" class="btn btn-navy"><i data-lucide="filter"></i> Filter</button>
  <a href="index.php?page=bkd" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Nama Dosen</th><th>Tahun Akademik</th><th>SKS Pengajaran</th><th>SKS Penelitian</th><th>SKS Pengabdian</th><th>SKS Penunjang</th><th>Total SKS</th><th>Status Kesimpulan</th><th style="text-align:right;" class="no-print">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td><strong><?= e($r['nama_dosen']) ?></strong></td>
            <td><?= e($r['tahun_ajaran'] . ' ' . $r['semester']) ?></td>
            <td><?= number_format((float)$r['sks_pengajaran'], 2) ?></td>
            <td><?= number_format((float)$r['sks_penelitian'], 2) ?></td>
            <td><?= number_format((float)$r['sks_pengabdian'], 2) ?></td>
            <td><?= number_format((float)$r['sks_penunjang'], 2) ?></td>
            <td><strong><?= number_format((float)$r['total_sks'], 2) ?></strong></td>
            <td><?= statusBadge($r['status_kesimpulan']) ?></td>
            <td class="no-print">
              <div class="td-actions" style="justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick='showDetailBkd(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="eye"></i> Detail</button>
                <?php if (isAdmin()): ?>
                  <form id="delBkd_<?= $r['id_bkd'] ?>" method="post" action="index.php?page=bkd">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_bkd" value="<?= $r['id_bkd'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delBkd_<?= $r['id_bkd'] ?>', '<?= e($r['nama_dosen'] . ' ' . $r['tahun_ajaran']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'bkd', 'nidn' => $fDosen, 'ta' => $fTa ?: '']) ?>
</div>

<!-- Modal Detail BKD -->
<div class="modal-backdrop" id="modalDetailBkd"><div class="modal-dialog"><div class="modal-header"><h3>Detail Beban Kerja Dosen</h3><button type="button" class="modal-close" onclick="closeModal('modalDetailBkd')">&times;</button></div>
<div class="modal-body" id="detailBkdBody"></div>
<div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalDetailBkd')">Tutup</button></div></div></div>

<?php if (isAdmin()): ?>
<div class="modal-backdrop" id="modalUpsertBkd"><div class="modal-dialog"><div class="modal-header"><h3>Input / Perbarui Rekap BKD</h3><button type="button" class="modal-close" onclick="closeModal('modalUpsertBkd')">&times;</button></div>
<form method="post" action="index.php?page=bkd" data-loading><?= csrfField() ?><input type="hidden" name="action" value="upsert">
<div class="modal-body">
  <div class="form-grid">
    <div class="form-group"><label>Dosen</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Tahun Akademik</label><select name="id_ta" class="form-select"><?php foreach ($taList as $t): ?><option value="<?= $t['id_ta'] ?>"><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>SKS Pengajaran</label><input type="number" step="0.25" name="sks_pengajaran" class="form-control" value="6.00" required></div>
    <div class="form-group"><label>SKS Penelitian</label><input type="number" step="0.25" name="sks_penelitian" class="form-control" value="4.00" required></div>
    <div class="form-group"><label>SKS Pengabdian</label><input type="number" step="0.25" name="sks_pengabdian" class="form-control" value="2.00" required></div>
    <div class="form-group"><label>SKS Penunjang</label><input type="number" step="0.25" name="sks_penunjang" class="form-control" value="2.00" required></div>
  </div>
  <p style="font-size:12px;color:var(--text-secondary);margin:0;">Status kesimpulan (Tidak Memenuhi &lt; 12 SKS, Memenuhi 12-16 SKS, Lebih &gt; 16 SKS) dihitung otomatis oleh Trigger MySQL.</p>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalUpsertBkd')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalSpBkd"><div class="modal-dialog modal-sm"><div class="modal-header"><h3>Hitung Otomatis BKD (Stored Procedure)</h3><button type="button" class="modal-close" onclick="closeModal('modalSpBkd')">&times;</button></div>
<form method="post" action="index.php?page=bkd" data-loading><?= csrfField() ?><input type="hidden" name="action" value="hitung_sp">
<div class="modal-body">
  <div class="form-group"><label>Dosen</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Tahun Akademik</label><select name="id_ta" class="form-select"><?php foreach ($taList as $t): ?><option value="<?= $t['id_ta'] ?>"><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalSpBkd')">Batal</button><button type="submit" class="btn btn-primary">Jalankan Kalkulasi</button></div></form></div></div>
<?php endif; ?>

<script>
function showDetailBkd(r) {
  const html = `
    <table class="data-table">
      <tr><th>Dosen</th><td><strong>${r.nama_dosen}</strong> (<code>${r.nidn}</code>)</td></tr>
      <tr><th>Tahun Akademik</th><td>${r.tahun_ajaran} ${r.semester}</td></tr>
      <tr><th>SKS Pengajaran</th><td>${Number(r.sks_pengajaran).toFixed(2)} SKS</td></tr>
      <tr><th>SKS Penelitian</th><td>${Number(r.sks_penelitian).toFixed(2)} SKS</td></tr>
      <tr><th>SKS Pengabdian</th><td>${Number(r.sks_pengabdian).toFixed(2)} SKS</td></tr>
      <tr><th>SKS Penunjang</th><td>${Number(r.sks_penunjang).toFixed(2)} SKS</td></tr>
      <tr><th>Total Beban Kerja</th><td><strong>${Number(r.total_sks).toFixed(2)} SKS</strong></td></tr>
      <tr><th>Kesimpulan</th><td><strong>${r.status_kesimpulan}</strong></td></tr>
    </table>`;
  document.getElementById('detailBkdBody').innerHTML = html;
  openModal('modalDetailBkd');
}

document.addEventListener('DOMContentLoaded', () => {
  const labels = <?= json_encode(array_map(fn($r) => mb_strimwidth(explode(',', $r['nama_dosen'])[0], 0, 20, '..'), $chartRows)) ?>;
  new Chart(document.getElementById('chartBkd'), {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [
        { label: 'Pengajaran', data: <?= json_encode(array_map('floatval', array_column($chartRows, 'sks_pengajaran'))) ?>, backgroundColor: '#172554' },
        { label: 'Penelitian', data: <?= json_encode(array_map('floatval', array_column($chartRows, 'sks_penelitian'))) ?>, backgroundColor: '#1D4ED8' },
        { label: 'Pengabdian', data: <?= json_encode(array_map('floatval', array_column($chartRows, 'sks_pengabdian'))) ?>, backgroundColor: '#F5B942' },
        { label: 'Penunjang',  data: <?= json_encode(array_map('floatval', array_column($chartRows, 'sks_penunjang'))) ?>, backgroundColor: '#16A34A' }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true } }
    }
  });
});
</script>

<?php renderFooter(); ?>
