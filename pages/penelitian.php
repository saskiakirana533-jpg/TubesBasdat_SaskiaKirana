<?php
$pdo = getDB();
$canEdit = canManageTriDharma();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEdit) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data penelitian.');
        header('Location: index.php?page=penelitian');
        exit;
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO penelitian (judul_penelitian, tahun_pelaksanaan, besar_dana, id_sumber_dana) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['judul_penelitian']), (int)$_POST['tahun_pelaksanaan'], (float)$_POST['besar_dana'], (int)$_POST['id_sumber_dana']]);
            $newId = (int)$pdo->lastInsertId();
            if (!empty($_POST['ketua_nidn'])) {
                $pdo->prepare("INSERT INTO anggota_penelitian (nidn, id_penelitian, peran) VALUES (?, ?, 'Ketua')")->execute([$_POST['ketua_nidn'], $newId]);
            }
            $pdo->commit();
            setFlash('success', 'Data penelitian berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE penelitian SET judul_penelitian = ?, tahun_pelaksanaan = ?, besar_dana = ?, id_sumber_dana = ? WHERE id_penelitian = ?");
            $stmt->execute([trim($_POST['judul_penelitian']), (int)$_POST['tahun_pelaksanaan'], (float)$_POST['besar_dana'], (int)$_POST['id_sumber_dana'], (int)$_POST['id_penelitian']]);
            setFlash('success', 'Data penelitian berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM penelitian WHERE id_penelitian = ?");
            $stmt->execute([(int)$_POST['id_penelitian']]);
            setFlash('success', 'Data penelitian berhasil dihapus.');
        } elseif ($action === 'add_anggota_dosen') {
            $stmt = $pdo->prepare("INSERT INTO anggota_penelitian (nidn, id_penelitian, peran) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_penelitian'], $_POST['peran']]);
            setFlash('success', 'Anggota dosen penelitian berhasil ditambahkan.');
        } elseif ($action === 'del_anggota_dosen') {
            $stmt = $pdo->prepare("DELETE FROM anggota_penelitian WHERE nidn = ? AND id_penelitian = ?");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_penelitian']]);
            setFlash('success', 'Anggota dosen penelitian dihapus.');
        } elseif ($action === 'add_anggota_mhs') {
            $stmt = $pdo->prepare("INSERT INTO mahasiswa_peserta_penelitian (id_penelitian, nim, peran) VALUES (?, ?, ?)");
            $stmt->execute([(int)$_POST['id_penelitian'], $_POST['nim'], $_POST['peran']]);
            setFlash('success', 'Mahasiswa peserta penelitian berhasil ditambahkan.');
        } elseif ($action === 'del_anggota_mhs') {
            $stmt = $pdo->prepare("DELETE FROM mahasiswa_peserta_penelitian WHERE id_penelitian = ? AND nim = ?");
            $stmt->execute([(int)$_POST['id_penelitian'], $_POST['nim']]);
            setFlash('success', 'Mahasiswa peserta penelitian dihapus.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=penelitian' . (!empty($_POST['detail_id']) ? '&detail=' . (int)$_POST['detail_id'] : ''));
    exit;
}

$q = trim($_GET['q'] ?? '');
$fTahun = (int)($_GET['tahun'] ?? 0);
$fSumber = (int)($_GET['sumber'] ?? 0);
$hal = (int)($_GET['hal'] ?? 1);
$detailId = (int)($_GET['detail'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(p.judul_penelitian LIKE ? OR sd.nama_sumber LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($fTahun > 0) {
    $where[] = "p.tahun_pelaksanaan = ?";
    $params[] = $fTahun;
}
if ($fSumber > 0) {
    $where[] = "p.id_sumber_dana = ?";
    $params[] = $fSumber;
}
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM penelitian p JOIN sumber_dana sd ON sd.id_sumber_dana = p.id_sumber_dana WHERE $ws",
    "SELECT p.*, sd.nama_sumber, sd.kategori,
            GROUP_CONCAT(DISTINCT CONCAT(d.nama_dosen, ' (', ap.peran, ')') ORDER BY FIELD(ap.peran,'Ketua','Anggota'), d.nama_dosen SEPARATOR '; ') AS anggota_dosen,
            COUNT(DISTINCT mpp.nim) AS jml_mhs
     FROM penelitian p
     JOIN sumber_dana sd ON sd.id_sumber_dana = p.id_sumber_dana
     LEFT JOIN anggota_penelitian ap ON ap.id_penelitian = p.id_penelitian
     LEFT JOIN dosen d ON d.nidn = ap.nidn
     LEFT JOIN mahasiswa_peserta_penelitian mpp ON mpp.id_penelitian = p.id_penelitian
     WHERE $ws
     GROUP BY p.id_penelitian
     ORDER BY p.tahun_pelaksanaan DESC, p.id_penelitian DESC",
    $params,
    $hal,
    10
);

$statTotal = (int)$pdo->query("SELECT COUNT(*) FROM penelitian")->fetchColumn();
$statDana  = (float)$pdo->query("SELECT COALESCE(SUM(besar_dana),0) FROM penelitian")->fetchColumn();
$statDosen = (int)$pdo->query("SELECT COUNT(DISTINCT nidn) FROM anggota_penelitian")->fetchColumn();

$sumberList = $pdo->query("SELECT * FROM sumber_dana ORDER BY nama_sumber")->fetchAll();
$tahunList  = $pdo->query("SELECT DISTINCT tahun_pelaksanaan FROM penelitian ORDER BY tahun_pelaksanaan DESC")->fetchAll(PDO::FETCH_COLUMN);
$dosenList  = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();
$mhsList    = $pdo->query("SELECT nim, nama_mahasiswa FROM mahasiswa ORDER BY nama_mahasiswa")->fetchAll();

$detailData = null;
if ($detailId > 0) {
    $st = $pdo->prepare("SELECT p.*, sd.nama_sumber FROM penelitian p JOIN sumber_dana sd ON sd.id_sumber_dana = p.id_sumber_dana WHERE p.id_penelitian = ?");
    $st->execute([$detailId]);
    $detailData = $st->fetch();
    if ($detailData) {
        $stD = $pdo->prepare("SELECT ap.*, d.nama_dosen FROM anggota_penelitian ap JOIN dosen d ON d.nidn = ap.nidn WHERE ap.id_penelitian = ? ORDER BY FIELD(ap.peran,'Ketua','Anggota')");
        $stD->execute([$detailId]);
        $detailDosen = $stD->fetchAll();

        $stM = $pdo->prepare("SELECT mpp.*, m.nama_mahasiswa, m.angkatan FROM mahasiswa_peserta_penelitian mpp JOIN mahasiswa m ON m.nim = mpp.nim WHERE mpp.id_penelitian = ?");
        $stM->execute([$detailId]);
        $detailMhs = $stM->fetchAll();
    }
}

renderHeader('Penelitian', [['label' => 'Data Akademik'], ['label' => 'Penelitian']], 'penelitian');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Penelitian</h1>
    <p class="page-subtitle">Pengelolaan kegiatan penelitian dosen, pendanaan, anggota tim peneliti, dan mahasiswa peserta penelitian.</p>
  </div>
  <div class="page-actions">
    <a href="index.php?page=dokumen" class="btn btn-outline"><i data-lucide="upload"></i> Unggah Dokumen Bukti</a>
    <?php if ($canEdit): ?>
      <button type="button" class="btn btn-primary" onclick="openModal('modalAddPenelitian')"><i data-lucide="plus"></i> Tambah Penelitian</button>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid-3">
  <div class="stat-card"><div><div class="stat-label">Total Penelitian</div><div class="stat-value"><?= $statTotal ?></div><div class="stat-desc">Judul penelitian terdata</div></div><div class="stat-icon blue"><i data-lucide="microscope"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Total Dana Penelitian</div><div class="stat-value" style="font-size:20px;"><?= formatRupiah($statDana) ?></div><div class="stat-desc">Akumulasi pendanaan riset</div></div><div class="stat-icon gold"><i data-lucide="banknote"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Jumlah Dosen Terlibat</div><div class="stat-value"><?= $statDosen ?></div><div class="stat-desc">Dosen aktif meneliti</div></div><div class="stat-icon green"><i data-lucide="users"></i></div></div>
</div>

<?php if ($detailData): ?>
<div class="card" style="border-color:var(--primary);">
  <div class="card-header" style="background:#f8fbff;">
    <div>
      <span class="badge badge-primary">Kelola Anggota Tim &amp; Mahasiswa</span>
      <h3 class="card-title" style="margin-top:4px;"><?= e($detailData['judul_penelitian']) ?> (<?= e($detailData['tahun_pelaksanaan']) ?>)</h3>
    </div>
    <a href="index.php?page=penelitian" class="btn btn-outline btn-sm">Tutup Panel</a>
  </div>
  <div class="card-body">
    <div class="charts-grid" style="margin-bottom:0;">
      <div class="col-span-6">
        <h4 style="margin:0 0 10px;color:var(--navy);">Anggota Dosen Peneliti</h4>
        <table class="data-table" style="margin-bottom:12px;">
          <thead><tr><th>Dosen</th><th>Peran</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
          <tbody>
            <?php foreach ($detailDosen as $dd): ?>
              <tr>
                <td><strong><?= e($dd['nama_dosen']) ?></strong></td>
                <td><span class="badge <?= $dd['peran'] === 'Ketua' ? 'badge-gold' : 'badge-info' ?>"><?= e($dd['peran']) ?></span></td>
                <?php if ($canEdit): ?>
                  <td>
                    <form id="delAngPen_<?= e($dd['nidn']) ?>" method="post" action="index.php?page=penelitian">
                      <?= csrfField() ?><input type="hidden" name="action" value="del_anggota_dosen"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_penelitian" value="<?= $detailId ?>"><input type="hidden" name="nidn" value="<?= e($dd['nidn']) ?>">
                      <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delAngPen_<?= e($dd['nidn']) ?>', '<?= e($dd['nama_dosen']) ?>')"><i data-lucide="trash-2"></i></button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php if ($canEdit): ?>
          <form method="post" action="index.php?page=penelitian" style="display:flex;gap:8px;flex-wrap:wrap;">
            <?= csrfField() ?><input type="hidden" name="action" value="add_anggota_dosen"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_penelitian" value="<?= $detailId ?>">
            <select name="nidn" class="form-select" style="flex:1;min-width:180px;"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select>
            <select name="peran" class="form-select"><option>Ketua</option><option selected>Anggota</option></select>
            <button type="submit" class="btn btn-primary btn-sm">+ Tambah Dosen</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="col-span-6">
        <h4 style="margin:0 0 10px;color:var(--navy);">Mahasiswa Peserta Penelitian</h4>
        <table class="data-table" style="margin-bottom:12px;">
          <thead><tr><th>Mahasiswa</th><th>Peran</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
          <tbody>
            <?php if (empty($detailMhs)): ?>
              <tr><td colspan="3" style="color:var(--text-secondary);">Belum ada mahasiswa peserta.</td></tr>
            <?php else: foreach ($detailMhs as $dm): ?>
              <tr>
                <td><strong><?= e($dm['nama_mahasiswa']) ?></strong> (<code><?= e($dm['nim']) ?></code>)</td>
                <td><span class="badge badge-neutral"><?= e($dm['peran']) ?></span></td>
                <?php if ($canEdit): ?>
                  <td>
                    <form id="delMhsPen_<?= e($dm['nim']) ?>" method="post" action="index.php?page=penelitian">
                      <?= csrfField() ?><input type="hidden" name="action" value="del_anggota_mhs"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_penelitian" value="<?= $detailId ?>"><input type="hidden" name="nim" value="<?= e($dm['nim']) ?>">
                      <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delMhsPen_<?= e($dm['nim']) ?>', '<?= e($dm['nama_mahasiswa']) ?>')"><i data-lucide="trash-2"></i></button>
                    </form>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
        <?php if ($canEdit): ?>
          <form method="post" action="index.php?page=penelitian" style="display:flex;gap:8px;flex-wrap:wrap;">
            <?= csrfField() ?><input type="hidden" name="action" value="add_anggota_mhs"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_penelitian" value="<?= $detailId ?>">
            <select name="nim" class="form-select" style="flex:1;min-width:180px;"><?php foreach ($mhsList as $ml): ?><option value="<?= e($ml['nim']) ?>"><?= e($ml['nim'] . ' - ' . $ml['nama_mahasiswa']) ?></option><?php endforeach; ?></select>
            <select name="peran" class="form-select"><option>Asisten Peneliti</option><option>Pengembang Perangkat Lunak</option><option>Pengumpul Data</option><option>Enumerator</option></select>
            <button type="submit" class="btn btn-primary btn-sm">+ Tambah Mhs</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="penelitian">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari judul penelitian atau sumber dana..." value="<?= e($q) ?>">
  <select name="tahun" class="form-select">
    <option value="">Semua Tahun</option>
    <?php foreach ($tahunList as $th): ?><option value="<?= $th ?>" <?= $fTahun === (int)$th ? 'selected' : '' ?>><?= $th ?></option><?php endforeach; ?>
  </select>
  <select name="sumber" class="form-select">
    <option value="">Semua Sumber Dana</option>
    <?php foreach ($sumberList as $sd): ?><option value="<?= $sd['id_sumber_dana'] ?>" <?= $fSumber === (int)$sd['id_sumber_dana'] ? 'selected' : '' ?>><?= e($sd['nama_sumber']) ?></option><?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=penelitian" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Judul Penelitian</th><th>Tahun</th><th>Sumber Dana</th><th>Besar Dana</th><th>Anggota Penelitian</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php if (empty($pg['rows'])): ?>
          <tr><td colspan="7"><div class="empty-state"><h4>Data penelitian tidak ditemukan</h4></div></td></tr>
        <?php else: foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td style="max-width:340px;"><strong><?= e($r['judul_penelitian']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= e($r['tahun_pelaksanaan']) ?></span></td>
            <td><?= e($r['nama_sumber']) ?></td>
            <td style="white-space:nowrap;"><strong><?= formatRupiah($r['besar_dana']) ?></strong></td>
            <td style="font-size:12px;">
              <?= e($r['anggota_dosen'] ?: '-') ?>
              <?php if ((int)$r['jml_mhs'] > 0): ?>
                <div style="margin-top:3px;"><span class="badge badge-info"><?= (int)$r['jml_mhs'] ?> Mahasiswa</span></div>
              <?php endif; ?>
            </td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="index.php?page=penelitian&detail=<?= $r['id_penelitian'] ?>" class="btn btn-outline btn-sm"><i data-lucide="users"></i> Tim</a>
                <?php if ($canEdit): ?>
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditPen(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delPen_<?= $r['id_penelitian'] ?>" method="post" action="index.php?page=penelitian">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_penelitian" value="<?= $r['id_penelitian'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPen_<?= $r['id_penelitian'] ?>', '<?= e($r['judul_penelitian']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'penelitian', 'q' => $q, 'tahun' => $fTahun ?: '', 'sumber' => $fSumber ?: '']) ?>
</div>

<?php if ($canEdit): ?>
<div class="modal-backdrop" id="modalAddPenelitian"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Penelitian</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPenelitian')">&times;</button></div>
<form method="post" action="index.php?page=penelitian" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Judul Penelitian <span class="req">*</span></label><textarea name="judul_penelitian" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Pelaksanaan</label><input type="number" name="tahun_pelaksanaan" class="form-control" value="2026" min="2000" max="2035" required></div>
    <div class="form-group"><label>Besar Dana (Rp)</label><input type="number" name="besar_dana" class="form-control" min="0" value="50000000" required></div>
  </div>
  <div class="form-group"><label>Sumber Dana</label><select name="id_sumber_dana" class="form-select"><?php foreach ($sumberList as $sd): ?><option value="<?= $sd['id_sumber_dana'] ?>"><?= e($sd['nama_sumber']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Ketua Peneliti (Dosen)</label><select name="ketua_nidn" class="form-select"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPenelitian')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditPenelitian"><div class="modal-dialog"><div class="modal-header"><h3>Edit Penelitian</h3><button type="button" class="modal-close" onclick="closeModal('modalEditPenelitian')">&times;</button></div>
<form method="post" action="index.php?page=penelitian" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_penelitian" id="editPenId">
<div class="modal-body">
  <div class="form-group"><label>Judul Penelitian <span class="req">*</span></label><textarea name="judul_penelitian" id="editPenJudul" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Pelaksanaan</label><input type="number" name="tahun_pelaksanaan" id="editPenTahun" class="form-control" required></div>
    <div class="form-group"><label>Besar Dana (Rp)</label><input type="number" name="besar_dana" id="editPenDana" class="form-control" required></div>
  </div>
  <div class="form-group"><label>Sumber Dana</label><select name="id_sumber_dana" id="editPenSumber" class="form-select"><?php foreach ($sumberList as $sd): ?><option value="<?= $sd['id_sumber_dana'] ?>"><?= e($sd['nama_sumber']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditPenelitian')">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div></form></div></div>

<script>
function openEditPen(r) {
  document.getElementById('editPenId').value = r.id_penelitian;
  document.getElementById('editPenJudul').value = r.judul_penelitian;
  document.getElementById('editPenTahun').value = r.tahun_pelaksanaan;
  document.getElementById('editPenDana').value = r.besar_dana;
  document.getElementById('editPenSumber').value = r.id_sumber_dana;
  openModal('modalEditPenelitian');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
