<?php
$pdo = getDB();
$canEdit = canManageTriDharma();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEdit) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data pengabdian masyarakat.');
        header('Location: index.php?page=pengabdian');
        exit;
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO pengabdian_masyarakat (judul_pkm, tahun_pelaksanaan, lokasi, besar_dana, id_sumber_dana) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([trim($_POST['judul_pkm']), (int)$_POST['tahun_pelaksanaan'], trim($_POST['lokasi']), (float)$_POST['besar_dana'], (int)$_POST['id_sumber_dana']]);
            $newId = (int)$pdo->lastInsertId();
            if (!empty($_POST['ketua_nidn'])) {
                $pdo->prepare("INSERT INTO anggota_pengabdian (nidn, id_pkm, peran) VALUES (?, ?, 'Ketua')")->execute([$_POST['ketua_nidn'], $newId]);
            }
            $pdo->commit();
            setFlash('success', 'Kegiatan pengabdian masyarakat berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE pengabdian_masyarakat SET judul_pkm = ?, tahun_pelaksanaan = ?, lokasi = ?, besar_dana = ?, id_sumber_dana = ? WHERE id_pkm = ?");
            $stmt->execute([trim($_POST['judul_pkm']), (int)$_POST['tahun_pelaksanaan'], trim($_POST['lokasi']), (float)$_POST['besar_dana'], (int)$_POST['id_sumber_dana'], (int)$_POST['id_pkm']]);
            setFlash('success', 'Data pengabdian masyarakat berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM pengabdian_masyarakat WHERE id_pkm = ?");
            $stmt->execute([(int)$_POST['id_pkm']]);
            setFlash('success', 'Data pengabdian masyarakat berhasil dihapus.');
        } elseif ($action === 'add_anggota') {
            $stmt = $pdo->prepare("INSERT INTO anggota_pengabdian (nidn, id_pkm, peran) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_pkm'], $_POST['peran']]);
            setFlash('success', 'Anggota pengabdian berhasil ditambahkan.');
        } elseif ($action === 'del_anggota') {
            $stmt = $pdo->prepare("DELETE FROM anggota_pengabdian WHERE nidn = ? AND id_pkm = ?");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_pkm']]);
            setFlash('success', 'Anggota pengabdian dihapus.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=pengabdian' . (!empty($_POST['detail_id']) ? '&detail=' . (int)$_POST['detail_id'] : ''));
    exit;
}

$q = trim($_GET['q'] ?? '');
$fTahun = (int)($_GET['tahun'] ?? 0);
$hal = (int)($_GET['hal'] ?? 1);
$detailId = (int)($_GET['detail'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(pm.judul_pkm LIKE ? OR pm.lokasi LIKE ? OR sd.nama_sumber LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($fTahun > 0) {
    $where[] = "pm.tahun_pelaksanaan = ?";
    $params[] = $fTahun;
}
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM pengabdian_masyarakat pm JOIN sumber_dana sd ON sd.id_sumber_dana = pm.id_sumber_dana WHERE $ws",
    "SELECT pm.*, sd.nama_sumber,
            GROUP_CONCAT(DISTINCT CONCAT(d.nama_dosen, ' (', ap.peran, ')') ORDER BY FIELD(ap.peran,'Ketua','Anggota'), d.nama_dosen SEPARATOR '; ') AS anggota_dosen
     FROM pengabdian_masyarakat pm
     JOIN sumber_dana sd ON sd.id_sumber_dana = pm.id_sumber_dana
     LEFT JOIN anggota_pengabdian ap ON ap.id_pkm = pm.id_pkm
     LEFT JOIN dosen d ON d.nidn = ap.nidn
     WHERE $ws
     GROUP BY pm.id_pkm
     ORDER BY pm.tahun_pelaksanaan DESC, pm.id_pkm DESC",
    $params,
    $hal,
    10
);

$statTotal = (int)$pdo->query("SELECT COUNT(*) FROM pengabdian_masyarakat")->fetchColumn();
$statDana  = (float)$pdo->query("SELECT COALESCE(SUM(besar_dana),0) FROM pengabdian_masyarakat")->fetchColumn();
$statDosen = (int)$pdo->query("SELECT COUNT(DISTINCT nidn) FROM anggota_pengabdian")->fetchColumn();

$sumberList = $pdo->query("SELECT * FROM sumber_dana ORDER BY nama_sumber")->fetchAll();
$tahunList  = $pdo->query("SELECT DISTINCT tahun_pelaksanaan FROM pengabdian_masyarakat ORDER BY tahun_pelaksanaan DESC")->fetchAll(PDO::FETCH_COLUMN);
$dosenList  = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();

$detailData = null;
if ($detailId > 0) {
    $st = $pdo->prepare("SELECT * FROM pengabdian_masyarakat WHERE id_pkm = ?");
    $st->execute([$detailId]);
    $detailData = $st->fetch();
    if ($detailData) {
        $stD = $pdo->prepare("SELECT ap.*, d.nama_dosen FROM anggota_pengabdian ap JOIN dosen d ON d.nidn = ap.nidn WHERE ap.id_pkm = ? ORDER BY FIELD(ap.peran,'Ketua','Anggota')");
        $stD->execute([$detailId]);
        $detailDosen = $stD->fetchAll();
    }
}

renderHeader('Pengabdian Masyarakat', [['label' => 'Data Akademik'], ['label' => 'Pengabdian Masyarakat']], 'pengabdian');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Pengabdian kepada Masyarakat (PKM)</h1>
    <p class="page-subtitle">Pengelolaan kegiatan pengabdian masyarakat, lokasi pelaksanaan, sumber dana, dan tim dosen pelaksana.</p>
  </div>
  <div class="page-actions">
    <?php if ($canEdit): ?>
      <button type="button" class="btn btn-primary" onclick="openModal('modalAddPkm')"><i data-lucide="plus"></i> Tambah Pengabdian</button>
    <?php endif; ?>
  </div>
</div>

<div class="stats-grid-3">
  <div class="stat-card"><div><div class="stat-label">Total Kegiatan Pengabdian</div><div class="stat-value"><?= $statTotal ?></div><div class="stat-desc">Kegiatan PKM terlaksana</div></div><div class="stat-icon gold"><i data-lucide="heart-handshake"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Total Dana Pengabdian</div><div class="stat-value" style="font-size:20px;"><?= formatRupiah($statDana) ?></div><div class="stat-desc">Akumulasi pendanaan PKM</div></div><div class="stat-icon blue"><i data-lucide="banknote"></i></div></div>
  <div class="stat-card"><div><div class="stat-label">Jumlah Dosen Terlibat</div><div class="stat-value"><?= $statDosen ?></div><div class="stat-desc">Dosen aktif mengabdi</div></div><div class="stat-icon green"><i data-lucide="users"></i></div></div>
</div>

<?php if ($detailData): ?>
<div class="card" style="border-color:var(--primary);">
  <div class="card-header" style="background:#f8fbff;">
    <div>
      <span class="badge badge-gold">Kelola Anggota Pengabdian</span>
      <h3 class="card-title" style="margin-top:4px;"><?= e($detailData['judul_pkm']) ?></h3>
    </div>
    <a href="index.php?page=pengabdian" class="btn btn-outline btn-sm">Tutup</a>
  </div>
  <div class="card-body">
    <table class="data-table" style="margin-bottom:12px;">
      <thead><tr><th>Dosen</th><th>Peran</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($detailDosen as $dd): ?>
          <tr>
            <td><strong><?= e($dd['nama_dosen']) ?></strong></td>
            <td><span class="badge <?= $dd['peran'] === 'Ketua' ? 'badge-gold' : 'badge-info' ?>"><?= e($dd['peran']) ?></span></td>
            <?php if ($canEdit): ?>
              <td>
                <form id="delAngPkm_<?= e($dd['nidn']) ?>" method="post" action="index.php?page=pengabdian">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_anggota"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_pkm" value="<?= $detailId ?>"><input type="hidden" name="nidn" value="<?= e($dd['nidn']) ?>">
                  <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delAngPkm_<?= e($dd['nidn']) ?>', '<?= e($dd['nama_dosen']) ?>')"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($canEdit): ?>
      <form method="post" action="index.php?page=pengabdian" style="display:flex;gap:8px;flex-wrap:wrap;">
        <?= csrfField() ?><input type="hidden" name="action" value="add_anggota"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_pkm" value="<?= $detailId ?>">
        <select name="nidn" class="form-select" style="flex:1;min-width:200px;"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select>
        <select name="peran" class="form-select"><option>Ketua</option><option selected>Anggota</option></select>
        <button type="submit" class="btn btn-primary btn-sm">+ Tambah Anggota</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="pengabdian">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari judul pengabdian atau lokasi..." value="<?= e($q) ?>">
  <select name="tahun" class="form-select">
    <option value="">Semua Tahun</option>
    <?php foreach ($tahunList as $th): ?><option value="<?= $th ?>" <?= $fTahun === (int)$th ? 'selected' : '' ?>><?= $th ?></option><?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=pengabdian" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Judul Pengabdian</th><th>Tahun</th><th>Lokasi</th><th>Sumber Dana</th><th>Besar Dana</th><th>Anggota</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td style="max-width:300px;"><strong><?= e($r['judul_pkm']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= e($r['tahun_pelaksanaan']) ?></span></td>
            <td><?= e($r['lokasi']) ?></td>
            <td><?= e($r['nama_sumber']) ?></td>
            <td style="white-space:nowrap;"><strong><?= formatRupiah($r['besar_dana']) ?></strong></td>
            <td style="font-size:12px;"><?= e($r['anggota_dosen'] ?: '-') ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="index.php?page=pengabdian&detail=<?= $r['id_pkm'] ?>" class="btn btn-outline btn-sm"><i data-lucide="users"></i> Tim</a>
                <?php if ($canEdit): ?>
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditPkm(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delPkm_<?= $r['id_pkm'] ?>" method="post" action="index.php?page=pengabdian">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_pkm" value="<?= $r['id_pkm'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPkm_<?= $r['id_pkm'] ?>', '<?= e($r['judul_pkm']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'pengabdian', 'q' => $q, 'tahun' => $fTahun ?: '']) ?>
</div>

<?php if ($canEdit): ?>
<div class="modal-backdrop" id="modalAddPkm"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Pengabdian Masyarakat</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPkm')">&times;</button></div>
<form method="post" action="index.php?page=pengabdian" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Judul Pengabdian <span class="req">*</span></label><textarea name="judul_pkm" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Pelaksanaan</label><input type="number" name="tahun_pelaksanaan" class="form-control" value="2026" required></div>
    <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" class="form-control" required></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Besar Dana (Rp)</label><input type="number" name="besar_dana" class="form-control" value="25000000" required></div>
    <div class="form-group"><label>Sumber Dana</label><select name="id_sumber_dana" class="form-select"><?php foreach ($sumberList as $sd): ?><option value="<?= $sd['id_sumber_dana'] ?>"><?= e($sd['nama_sumber']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-group"><label>Ketua Pelaksana (Dosen)</label><select name="ketua_nidn" class="form-select"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPkm')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditPkm"><div class="modal-dialog"><div class="modal-header"><h3>Edit Pengabdian Masyarakat</h3><button type="button" class="modal-close" onclick="closeModal('modalEditPkm')">&times;</button></div>
<form method="post" action="index.php?page=pengabdian" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_pkm" id="editPkmId">
<div class="modal-body">
  <div class="form-group"><label>Judul Pengabdian</label><textarea name="judul_pkm" id="editPkmJudul" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun</label><input type="number" name="tahun_pelaksanaan" id="editPkmTahun" class="form-control" required></div>
    <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" id="editPkmLokasi" class="form-control" required></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Besar Dana (Rp)</label><input type="number" name="besar_dana" id="editPkmDana" class="form-control" required></div>
    <div class="form-group"><label>Sumber Dana</label><select name="id_sumber_dana" id="editPkmSumber" class="form-select"><?php foreach ($sumberList as $sd): ?><option value="<?= $sd['id_sumber_dana'] ?>"><?= e($sd['nama_sumber']) ?></option><?php endforeach; ?></select></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditPkm')">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div></form></div></div>

<script>
function openEditPkm(r) {
  document.getElementById('editPkmId').value = r.id_pkm;
  document.getElementById('editPkmJudul').value = r.judul_pkm;
  document.getElementById('editPkmTahun').value = r.tahun_pelaksanaan;
  document.getElementById('editPkmLokasi').value = r.lokasi;
  document.getElementById('editPkmDana').value = r.besar_dana;
  document.getElementById('editPkmSumber').value = r.id_sumber_dana;
  openModal('modalEditPkm');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
