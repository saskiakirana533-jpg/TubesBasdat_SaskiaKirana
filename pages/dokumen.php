<?php
$pdo = getDB();
$user = currentUser();
$canUpload = isAdmin() || isDosen();
$canVerify = canVerifyDocument();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'upload') {
            if (!$canUpload) {
                throw new Exception('Anda tidak memiliki izin mengunggah dokumen.');
            }
            $nidn = isDosen() && !empty($user['nidn']) ? $user['nidn'] : trim($_POST['nidn']);
            $jenis = trim($_POST['jenis_dokumen']);
            $idPeriode = (int)$_POST['id_periode'];

            if (empty($_FILES['berkas']['name'])) {
                throw new Exception('Pilih berkas PDF untuk diunggah.');
            }
            $ext = strtolower(pathinfo($_FILES['berkas']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'pdf') {
                throw new Exception('Format berkas wajib PDF.');
            }

            $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($_FILES['berkas']['name'], PATHINFO_FILENAME));
            $fileName = date('Ymd_His') . '_' . $safeName . '.pdf';
            $destDir  = __DIR__ . '/../uploads/dokumen/';
            if (!is_dir($destDir)) {
                mkdir($destDir, 0777, true);
            }
            if (!move_uploaded_file($_FILES['berkas']['tmp_name'], $destDir . $fileName)) {
                throw new Exception('Gagal menyimpan berkas ke server.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO dokumen_bukti (jenis_dokumen, nama_berkas, tanggal_unggah, status_verifikasi, catatan_verifikasi, nidn, id_periode, id_pengguna)
                VALUES (?, ?, CURDATE(), 'Menunggu', NULL, ?, ?, NULL)
            ");
            $stmt->execute([$jenis, $fileName, $nidn, $idPeriode]);
            setFlash('success', "Dokumen \"$fileName\" berhasil diunggah dan menunggu verifikasi.");
        } elseif ($action === 'verify') {
            if (!$canVerify) {
                throw new Exception('Hanya Admin Prodi yang dapat memverifikasi dokumen.');
            }
            $idDok = (int)$_POST['id_dokumen'];
            $status = $_POST['status_verifikasi'];
            $catatan = trim($_POST['catatan_verifikasi'] ?? '') ?: null;
            if (!in_array($status, ['Terverifikasi', 'Menunggu', 'Perlu Perbaikan'], true)) {
                throw new Exception('Status verifikasi tidak valid.');
            }
            $stmt = $pdo->prepare("UPDATE dokumen_bukti SET status_verifikasi = ?, catatan_verifikasi = ?, id_pengguna = ? WHERE id_dokumen = ?");
            $stmt->execute([$status, $catatan, $user['id_pengguna'], $idDok]);
            setFlash('success', "Status dokumen diperbarui menjadi \"$status\".");
        } elseif ($action === 'delete') {
            $idDok = (int)$_POST['id_dokumen'];
            $stCheck = $pdo->prepare("SELECT nidn, nama_berkas FROM dokumen_bukti WHERE id_dokumen = ?");
            $stCheck->execute([$idDok]);
            $doc = $stCheck->fetch();
            if (!$doc || (!isAdmin() && $doc['nidn'] !== ($user['nidn'] ?? ''))) {
                throw new Exception('Anda tidak berhak menghapus dokumen ini.');
            }
            $pdo->prepare("DELETE FROM dokumen_bukti WHERE id_dokumen = ?")->execute([$idDok]);
            $path = __DIR__ . '/../uploads/dokumen/' . $doc['nama_berkas'];
            if (is_file($path)) {
                @unlink($path);
            }
            setFlash('success', 'Dokumen bukti berhasil dihapus.');
        }
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: index.php?page=dokumen');
    exit;
}

$q       = trim($_GET['q'] ?? '');
$fDosen  = trim($_GET['nidn'] ?? '');
$fJenis  = trim($_GET['jenis'] ?? '');
$fPeriode= (int)($_GET['periode'] ?? 0);
$fStatus = trim($_GET['status'] ?? '');
$hal     = (int)($_GET['hal'] ?? 1);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(db.nama_berkas LIKE ? OR db.jenis_dokumen LIKE ? OR d.nama_dosen LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($fDosen !== '') { $where[] = "db.nidn = ?"; $params[] = $fDosen; }
if ($fJenis !== '') { $where[] = "db.jenis_dokumen = ?"; $params[] = $fJenis; }
if ($fPeriode > 0) { $where[] = "db.id_periode = ?"; $params[] = $fPeriode; }
if ($fStatus !== '') { $where[] = "db.status_verifikasi = ?"; $params[] = $fStatus; }
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM dokumen_bukti db JOIN dosen d ON d.nidn = db.nidn WHERE $ws",
    "SELECT db.*, d.nama_dosen, pa.nama_periode, p.username AS verifikator
     FROM dokumen_bukti db
     JOIN dosen d ON d.nidn = db.nidn
     JOIN periode_akreditasi pa ON pa.id_periode = db.id_periode
     LEFT JOIN pengguna p ON p.id_pengguna = db.id_pengguna
     WHERE $ws
     ORDER BY FIELD(db.status_verifikasi, 'Perlu Perbaikan', 'Menunggu', 'Terverifikasi'), db.tanggal_unggah DESC",
    $params,
    $hal,
    10
);

$statTotal  = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti")->fetchColumn();
$statVerif  = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti WHERE status_verifikasi = 'Terverifikasi'")->fetchColumn();
$statTunggu = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti WHERE status_verifikasi = 'Menunggu'")->fetchColumn();
$statTolak  = (int)$pdo->query("SELECT COUNT(*) FROM dokumen_bukti WHERE status_verifikasi = 'Perlu Perbaikan'")->fetchColumn();

$dosenList   = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();
$periodeList = $pdo->query("SELECT id_periode, nama_periode FROM periode_akreditasi ORDER BY id_periode DESC")->fetchAll();
$jenisList   = $pdo->query("SELECT DISTINCT jenis_dokumen FROM dokumen_bukti ORDER BY jenis_dokumen")->fetchAll(PDO::FETCH_COLUMN);

renderHeader('Dokumen Bukti Akreditasi', [['label' => 'Manajemen Data'], ['label' => 'Dokumen Bukti']], 'dokumen');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Dokumen Bukti Akreditasi</h1>
    <p class="page-subtitle">Document Management System (DMS) untuk pengumpulan, pratinjau PDF, dan verifikasi berkas Tri Dharma per periode akreditasi.</p>
  </div>
  <div class="page-actions">
    <?php if ($canUpload): ?>
      <button type="button" class="btn btn-primary" onclick="openModal('modalUploadDok')"><i data-lucide="upload"></i> Upload Dokumen</button>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid-4">
  <div class="stat-card"><div><div class="stat-label">Total Dokumen</div><div class="stat-value"><?= $statTotal ?></div><div class="stat-desc">Berkas bukti tersimpan</div></div><div class="stat-icon navy"><i data-lucide="files"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Terverifikasi</div><div class="stat-value" style="color:var(--success);"><?= $statVerif ?></div><div class="stat-desc">Siap lampiran akreditasi</div></div><div class="stat-icon green"><i data-lucide="check-circle-2"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Menunggu Verifikasi</div><div class="stat-value" style="color:var(--warning);"><?= $statTunggu ?></div><div class="stat-desc">Antrean pemeriksaan Admin</div></div><div class="stat-icon orange"><i data-lucide="clock"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Perlu Perbaikan</div><div class="stat-value" style="color:var(--danger);"><?= $statTolak ?></div><div class="stat-desc">Ditolak / butuh revisi</div></div><div class="stat-icon red"><i data-lucide="alert-circle"></i></div></div>
</div>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="dokumen">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:170px;" placeholder="Cari nama berkas atau dosen..." value="<?= e($q) ?>">
  <select name="nidn" class="form-select"><option value="">Semua Dosen</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>" <?= $fDosen === $d['nidn'] ? 'selected' : '' ?>><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select>
  <select name="jenis" class="form-select"><option value="">Semua Jenis Dokumen</option><?php foreach ($jenisList as $jn): ?><option value="<?= e($jn) ?>" <?= $fJenis === $jn ? 'selected' : '' ?>><?= e($jn) ?></option><?php endforeach; ?></select>
  <select name="periode" class="form-select"><option value="">Semua Periode</option><?php foreach ($periodeList as $pr): ?><option value="<?= $pr['id_periode'] ?>" <?= $fPeriode === (int)$pr['id_periode'] ? 'selected' : '' ?>><?= e($pr['nama_periode']) ?></option><?php endforeach; ?></select>
  <select name="status" class="form-select">
    <option value="">Semua Status</option>
    <?php foreach (['Terverifikasi', 'Menunggu', 'Perlu Perbaikan'] as $st): ?><option value="<?= e($st) ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=dokumen" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Nama Dokumen</th><th>Jenis Dokumen</th><th>Nama Dosen</th><th>Periode Akreditasi</th><th>Tanggal Unggah</th><th>Status Verifikasi</th><th>Verifikator</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($pg['rows'])): ?>
          <tr><td colspan="9"><div class="empty-state"><h4>Dokumen bukti tidak ditemukan</h4></div></td></tr>
        <?php else: foreach ($pg['rows'] as $i => $r):
          $fileUrl = 'uploads/dokumen/' . rawurlencode($r['nama_berkas']);
        ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td>
              <strong><?= e($r['nama_berkas']) ?></strong>
              <?php if (!empty($r['catatan_verifikasi'])): ?>
                <div style="font-size:11.5px;color:var(--text-secondary);margin-top:2px;">Catatan: <?= e($r['catatan_verifikasi']) ?></div>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-neutral"><?= e($r['jenis_dokumen']) ?></span></td>
            <td><?= e($r['nama_dosen']) ?></td>
            <td style="font-size:12px;max-width:190px;"><?= e($r['nama_periode']) ?></td>
            <td style="white-space:nowrap;"><?= formatDateId($r['tanggal_unggah']) ?></td>
            <td><?= statusBadge($r['status_verifikasi']) ?></td>
            <td><?= $r['verifikator'] ? '<code>' . e($r['verifikator']) . '</code>' : '-' ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" title="Preview PDF" onclick="previewPdfModal('<?= e($fileUrl) ?>', '<?= e($r['nama_berkas']) ?>')">
                  <i data-lucide="eye"></i>
                </button>
                <a href="<?= e($fileUrl) ?>" download class="btn btn-outline btn-sm" title="Download">
                  <i data-lucide="download"></i>
                </a>
                <?php if ($canVerify): ?>
                  <form method="post" action="index.php?page=dokumen" style="display:inline;">
                    <?= csrfField() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="id_dokumen" value="<?= $r['id_dokumen'] ?>"><input type="hidden" name="status_verifikasi" value="Terverifikasi"><input type="hidden" name="catatan_verifikasi" value="Terverifikasi sesuai standar akreditasi">
                    <button type="submit" class="btn btn-success btn-sm" title="Verifikasi Dokumen"><i data-lucide="check"></i></button>
                  </form>
                  <button type="button" class="btn btn-warning btn-sm" title="Tolak dengan Catatan" onclick="openRejectModal(<?= $r['id_dokumen'] ?>, '<?= e($r['nama_berkas']) ?>')">
                    <i data-lucide="message-square-warning"></i>
                  </button>
                <?php endif; ?>
                <?php if (isAdmin() || (isDosen() && $r['nidn'] === ($user['nidn'] ?? ''))): ?>
                  <form id="delDok_<?= $r['id_dokumen'] ?>" method="post" action="index.php?page=dokumen">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_dokumen" value="<?= $r['id_dokumen'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delDok_<?= $r['id_dokumen'] ?>', '<?= e($r['nama_berkas']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'dokumen', 'q' => $q, 'nidn' => $fDosen, 'jenis' => $fJenis, 'periode' => $fPeriode ?: '', 'status' => $fStatus]) ?>
</div>

<?php if ($canUpload): ?>
<div class="modal-backdrop" id="modalUploadDok"><div class="modal-dialog"><div class="modal-header"><h3>Upload Dokumen Bukti (PDF)</h3><button type="button" class="modal-close" onclick="closeModal('modalUploadDok')">&times;</button></div>
<form method="post" action="index.php?page=dokumen" enctype="multipart/form-data" data-loading><?= csrfField() ?><input type="hidden" name="action" value="upload">
<div class="modal-body">
  <?php if (isAdmin()): ?>
    <div class="form-group"><label>Dosen Pemilik Dokumen</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
  <?php endif; ?>
  <div class="form-grid">
    <div class="form-group"><label>Jenis Dokumen</label>
      <select name="jenis_dokumen" class="form-select">
        <option>SK Jabatan Akademik</option>
        <option>SK Jabatan Struktural</option>
        <option>Ijazah Pendidikan Terakhir</option>
        <option>Artikel Jurnal Internasional</option>
        <option>Artikel Jurnal Nasional</option>
        <option>Sertifikat HKI</option>
        <option>Laporan Penelitian</option>
        <option>Laporan Pengabdian</option>
        <option>SK Pengampu Kelas</option>
        <option>Laporan BKD</option>
      </select>
    </div>
    <div class="form-group"><label>Periode Akreditasi</label><select name="id_periode" class="form-select"><?php foreach ($periodeList as $pr): ?><option value="<?= $pr['id_periode'] ?>"><?= e($pr['nama_periode']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-group"><label>Berkas PDF <span class="req">*</span></label><input type="file" name="berkas" accept="application/pdf,.pdf" class="form-control" required></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalUploadDok')">Batal</button><button type="submit" class="btn btn-primary">Unggah Dokumen</button></div></form></div></div>
<?php endif; ?>

<?php if ($canVerify): ?>
<div class="modal-backdrop" id="modalRejectDok"><div class="modal-dialog modal-sm"><div class="modal-header"><h3>Tolak / Minta Perbaikan</h3><button type="button" class="modal-close" onclick="closeModal('modalRejectDok')">&times;</button></div>
<form method="post" action="index.php?page=dokumen" data-loading><?= csrfField() ?><input type="hidden" name="action" value="verify"><input type="hidden" name="status_verifikasi" value="Perlu Perbaikan"><input type="hidden" name="id_dokumen" id="rejectDokId">
<div class="modal-body">
  <p id="rejectDokLabel" style="margin-top:0;font-weight:600;color:var(--navy);"></p>
  <div class="form-group"><label>Catatan Perbaikan <span class="req">*</span></label><textarea name="catatan_verifikasi" class="form-control" rows="3" required placeholder="Tuliskan alasan penolakan atau bagian yang perlu diperbaiki..."></textarea></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalRejectDok')">Batal</button><button type="submit" class="btn btn-danger">Kirim Catatan</button></div></form></div></div>

<script>
function openRejectModal(id, nama) {
  document.getElementById('rejectDokId').value = id;
  document.getElementById('rejectDokLabel').textContent = nama;
  openModal('modalRejectDok');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
