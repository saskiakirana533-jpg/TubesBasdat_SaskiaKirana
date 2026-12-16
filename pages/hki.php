<?php
$pdo = getDB();
$canEdit = canManageTriDharma();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEdit) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data HKI.');
        header('Location: index.php?page=hki');
        exit;
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO hki (judul_hki, jenis_hki, nomor_pencatatan, tahun) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['judul_hki']), $_POST['jenis_hki'], trim($_POST['nomor_pencatatan']), (int)$_POST['tahun']]);
            $newId = (int)$pdo->lastInsertId();
            if (!empty($_POST['nidn'])) {
                $pdo->prepare("INSERT INTO pencipta_hki (nidn, id_hki, urutan_pencipta) VALUES (?, ?, ?)")
                    ->execute([$_POST['nidn'], $newId, max(1, (int)($_POST['urutan_pencipta'] ?? 1))]);
            }
            $pdo->commit();
            setFlash('success', 'Data HKI berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $stmt = $pdo->prepare("UPDATE hki SET judul_hki = ?, jenis_hki = ?, nomor_pencatatan = ?, tahun = ? WHERE id_hki = ?");
            $stmt->execute([trim($_POST['judul_hki']), $_POST['jenis_hki'], trim($_POST['nomor_pencatatan']), (int)$_POST['tahun'], (int)$_POST['id_hki']]);
            setFlash('success', 'Data HKI berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM hki WHERE id_hki = ?");
            $stmt->execute([(int)$_POST['id_hki']]);
            setFlash('success', 'Data HKI berhasil dihapus.');
        } elseif ($action === 'add_pencipta') {
            $stmt = $pdo->prepare("INSERT INTO pencipta_hki (nidn, id_hki, urutan_pencipta) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_hki'], max(1, (int)$_POST['urutan_pencipta'])]);
            setFlash('success', 'Pencipta HKI berhasil ditambahkan.');
        } elseif ($action === 'del_pencipta') {
            $stmt = $pdo->prepare("DELETE FROM pencipta_hki WHERE nidn = ? AND id_hki = ?");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_hki']]);
            setFlash('success', 'Pencipta HKI dihapus.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=hki' . (!empty($_POST['detail_id']) ? '&detail=' . (int)$_POST['detail_id'] : ''));
    exit;
}

$q       = trim($_GET['q'] ?? '');
$fJenis  = trim($_GET['jenis'] ?? '');
$fTahun  = (int)($_GET['tahun'] ?? 0);
$hal     = (int)($_GET['hal'] ?? 1);
$detailId = (int)($_GET['detail'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(h.judul_hki LIKE ? OR h.nomor_pencatatan LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%";
}
if ($fJenis !== '') { $where[] = "h.jenis_hki = ?"; $params[] = $fJenis; }
if ($fTahun > 0) { $where[] = "h.tahun = ?"; $params[] = $fTahun; }
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM hki h WHERE $ws",
    "SELECT h.*,
            GROUP_CONCAT(DISTINCT CONCAT(d.nama_dosen, ' (ke-', ph.urutan_pencipta, ')') ORDER BY ph.urutan_pencipta ASC SEPARATOR '; ') AS daftar_pencipta
     FROM hki h
     LEFT JOIN pencipta_hki ph ON ph.id_hki = h.id_hki
     LEFT JOIN dosen d ON d.nidn = ph.nidn
     WHERE $ws
     GROUP BY h.id_hki
     ORDER BY h.tahun DESC, h.id_hki DESC",
    $params,
    $hal,
    10
);

$tahunList = $pdo->query("SELECT DISTINCT tahun FROM hki ORDER BY tahun DESC")->fetchAll(PDO::FETCH_COLUMN);
$dosenList = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();

$detailData = null;
if ($detailId > 0) {
    $st = $pdo->prepare("SELECT * FROM hki WHERE id_hki = ?");
    $st->execute([$detailId]);
    $detailData = $st->fetch();
    if ($detailData) {
        $stP = $pdo->prepare("SELECT ph.*, d.nama_dosen FROM pencipta_hki ph JOIN dosen d ON d.nidn = ph.nidn WHERE ph.id_hki = ? ORDER BY ph.urutan_pencipta ASC");
        $stP->execute([$detailId]);
        $detailPencipta = $stP->fetchAll();
    }
}

renderHeader('Hak Kekayaan Intelektual (HKI)', [['label' => 'Data Akademik'], ['label' => 'Hak Kekayaan Intelektual']], 'hki');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Hak Kekayaan Intelektual (HKI)</h1>
    <p class="page-subtitle">Pengelolaan hak cipta nasional/internasional, paten, nomor pencatatan DJKI, dan daftar pencipta dosen.</p>
  </div>
  <div class="page-actions">
    <a href="index.php?page=publikasi" class="btn btn-outline"><i data-lucide="file-text"></i> Lihat Publikasi</a>
    <?php if ($canEdit): ?>
      <button type="button" class="btn btn-primary" onclick="openModal('modalAddHki')"><i data-lucide="plus"></i> Tambah HKI</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($detailData): ?>
<div class="card" style="border-color:var(--primary);">
  <div class="card-header" style="background:#f8fbff;">
    <div>
      <span class="badge badge-gold">Kelola Pencipta HKI</span>
      <h3 class="card-title" style="margin-top:4px;"><?= e($detailData['judul_hki']) ?></h3>
    </div>
    <a href="index.php?page=hki" class="btn btn-outline btn-sm">Tutup</a>
  </div>
  <div class="card-body">
    <table class="data-table" style="margin-bottom:12px;">
      <thead><tr><th>Urutan Pencipta</th><th>Nama Dosen</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($detailPencipta as $dp): ?>
          <tr>
            <td><span class="badge badge-gold">Pencipta ke-<?= (int)$dp['urutan_pencipta'] ?></span></td>
            <td><strong><?= e($dp['nama_dosen']) ?></strong></td>
            <?php if ($canEdit): ?>
              <td>
                <form id="delPcp_<?= e($dp['nidn']) ?>" method="post" action="index.php?page=hki">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_pencipta"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_hki" value="<?= $detailId ?>"><input type="hidden" name="nidn" value="<?= e($dp['nidn']) ?>">
                  <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPcp_<?= e($dp['nidn']) ?>', '<?= e($dp['nama_dosen']) ?>')"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($canEdit): ?>
      <form method="post" action="index.php?page=hki" style="display:flex;gap:8px;flex-wrap:wrap;">
        <?= csrfField() ?><input type="hidden" name="action" value="add_pencipta"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_hki" value="<?= $detailId ?>">
        <select name="nidn" class="form-select" style="flex:1;min-width:200px;"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select>
        <input type="number" name="urutan_pencipta" class="form-control" min="1" max="20" value="1" style="width:130px;">
        <button type="submit" class="btn btn-primary btn-sm">+ Tambah Pencipta</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="hki">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari judul HKI atau nomor pencatatan..." value="<?= e($q) ?>">
  <select name="jenis" class="form-select">
    <option value="">Semua Jenis HKI</option>
    <?php foreach (['Hak Cipta Nasional','Hak Cipta Internasional','Paten','Paten Sederhana','Merek','Desain Industri'] as $jh): ?>
      <option value="<?= e($jh) ?>" <?= $fJenis === $jh ? 'selected' : '' ?>><?= e($jh) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="tahun" class="form-select"><option value="">Semua Tahun</option><?php foreach ($tahunList as $t): ?><option value="<?= $t ?>" <?= $fTahun === (int)$t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=hki" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Judul HKI</th><th>Jenis HKI</th><th>Nomor Pencatatan</th><th>Tahun</th><th>Pencipta</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td style="max-width:340px;"><strong><?= e($r['judul_hki']) ?></strong></td>
            <td><span class="badge <?= str_contains($r['jenis_hki'], 'Internasional') ? 'badge-gold' : 'badge-primary' ?>"><?= e($r['jenis_hki']) ?></span></td>
            <td><code><?= e($r['nomor_pencatatan']) ?></code></td>
            <td><?= e($r['tahun']) ?></td>
            <td style="font-size:12px;max-width:220px;"><?= e($r['daftar_pencipta'] ?: '-') ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="index.php?page=hki&detail=<?= $r['id_hki'] ?>" class="btn btn-outline btn-sm"><i data-lucide="users"></i></a>
                <?php if ($canEdit): ?>
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditHki(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delHki_<?= $r['id_hki'] ?>" method="post" action="index.php?page=hki">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_hki" value="<?= $r['id_hki'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delHki_<?= $r['id_hki'] ?>', '<?= e($r['judul_hki']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'hki', 'q' => $q, 'jenis' => $fJenis, 'tahun' => $fTahun ?: '']) ?>
</div>

<?php if ($canEdit): ?>
<div class="modal-backdrop" id="modalAddHki"><div class="modal-dialog"><div class="modal-header"><h3>Tambah HKI</h3><button type="button" class="modal-close" onclick="closeModal('modalAddHki')">&times;</button></div>
<form method="post" action="index.php?page=hki" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Judul HKI <span class="req">*</span></label><textarea name="judul_hki" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Jenis HKI</label><select name="jenis_hki" class="form-select"><option>Hak Cipta Nasional</option><option>Hak Cipta Internasional</option><option>Paten</option><option>Paten Sederhana</option><option>Merek</option><option>Desain Industri</option></select></div>
    <div class="form-group"><label>Tahun</label><input type="number" name="tahun" class="form-control" value="2026" required></div>
  </div>
  <div class="form-group"><label>Nomor Pencatatan</label><input type="text" name="nomor_pencatatan" class="form-control" required></div>
  <div class="form-grid">
    <div class="form-group"><label>Pencipta Utama</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Urutan Pencipta</label><input type="number" name="urutan_pencipta" class="form-control" min="1" value="1" required></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddHki')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditHki"><div class="modal-dialog"><div class="modal-header"><h3>Edit HKI</h3><button type="button" class="modal-close" onclick="closeModal('modalEditHki')">&times;</button></div>
<form method="post" action="index.php?page=hki" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_hki" id="editHkiId">
<div class="modal-body">
  <div class="form-group"><label>Judul HKI</label><textarea name="judul_hki" id="editHkiJudul" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Jenis HKI</label><select name="jenis_hki" id="editHkiJenis" class="form-select"><option>Hak Cipta Nasional</option><option>Hak Cipta Internasional</option><option>Paten</option><option>Paten Sederhana</option><option>Merek</option><option>Desain Industri</option></select></div>
    <div class="form-group"><label>Tahun</label><input type="number" name="tahun" id="editHkiTahun" class="form-control" required></div>
  </div>
  <div class="form-group"><label>Nomor Pencatatan</label><input type="text" name="nomor_pencatatan" id="editHkiNomor" class="form-control" required></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditHki')">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div></form></div></div>

<script>
function openEditHki(r) {
  document.getElementById('editHkiId').value = r.id_hki;
  document.getElementById('editHkiJudul').value = r.judul_hki;
  document.getElementById('editHkiJenis').value = r.jenis_hki;
  document.getElementById('editHkiTahun').value = r.tahun;
  document.getElementById('editHkiNomor').value = r.nomor_pencatatan;
  openModal('modalEditHki');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
