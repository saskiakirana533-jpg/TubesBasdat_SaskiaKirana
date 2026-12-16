<?php
$pdo = getDB();
$canEdit = canManageTriDharma();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEdit) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data publikasi.');
        header('Location: index.php?page=publikasi');
        exit;
    }

    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->beginTransaction();
            $doi = trim($_POST['doi'] ?? '') ?: null;
            $stmt = $pdo->prepare("INSERT INTO publikasi (judul_publikasi, tahun_terbit, doi, id_media) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['judul_publikasi']), (int)$_POST['tahun_terbit'], $doi, (int)$_POST['id_media']]);
            $newId = (int)$pdo->lastInsertId();
            if (!empty($_POST['nidn'])) {
                $pdo->prepare("INSERT INTO penulis_publikasi (nidn, id_publikasi, urutan_penulis) VALUES (?, ?, ?)")
                    ->execute([$_POST['nidn'], $newId, max(1, (int)($_POST['urutan_penulis'] ?? 1))]);
            }
            $pdo->commit();
            setFlash('success', 'Data publikasi berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $doi = trim($_POST['doi'] ?? '') ?: null;
            $stmt = $pdo->prepare("UPDATE publikasi SET judul_publikasi = ?, tahun_terbit = ?, doi = ?, id_media = ? WHERE id_publikasi = ?");
            $stmt->execute([trim($_POST['judul_publikasi']), (int)$_POST['tahun_terbit'], $doi, (int)$_POST['id_media'], (int)$_POST['id_publikasi']]);
            setFlash('success', 'Data publikasi berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM publikasi WHERE id_publikasi = ?");
            $stmt->execute([(int)$_POST['id_publikasi']]);
            setFlash('success', 'Data publikasi berhasil dihapus.');
        } elseif ($action === 'add_penulis') {
            $stmt = $pdo->prepare("INSERT INTO penulis_publikasi (nidn, id_publikasi, urutan_penulis) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_publikasi'], max(1, (int)$_POST['urutan_penulis'])]);
            setFlash('success', 'Penulis dosen berhasil ditambahkan ke publikasi.');
        } elseif ($action === 'del_penulis') {
            $stmt = $pdo->prepare("DELETE FROM penulis_publikasi WHERE nidn = ? AND id_publikasi = ?");
            $stmt->execute([$_POST['nidn'], (int)$_POST['id_publikasi']]);
            setFlash('success', 'Penulis dosen dihapus dari publikasi.');
        } elseif ($action === 'add_media') {
            $stmt = $pdo->prepare("INSERT INTO media_publikasi (nama_media, issn, jenis_media, peringkat_indeks) VALUES (?, ?, ?, ?)");
            $stmt->execute([trim($_POST['nama_media']), trim($_POST['issn']), $_POST['jenis_media'], trim($_POST['peringkat_indeks'])]);
            setFlash('success', 'Media publikasi baru berhasil ditambahkan.');
        }
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=publikasi' . (!empty($_POST['detail_id']) ? '&detail=' . (int)$_POST['detail_id'] : ''));
    exit;
}

$q       = trim($_GET['q'] ?? '');
$fTahun  = (int)($_GET['tahun'] ?? 0);
$fJenis  = trim($_GET['jenis_media'] ?? '');
$fIndex  = trim($_GET['peringkat'] ?? '');
$hal     = (int)($_GET['hal'] ?? 1);
$detailId = (int)($_GET['detail'] ?? 0);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(p.judul_publikasi LIKE ? OR p.doi LIKE ? OR mp.nama_media LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($fTahun > 0) { $where[] = "p.tahun_terbit = ?"; $params[] = $fTahun; }
if ($fJenis !== '') { $where[] = "mp.jenis_media = ?"; $params[] = $fJenis; }
if ($fIndex !== '') { $where[] = "mp.peringkat_indeks = ?"; $params[] = $fIndex; }
$ws = implode(' AND ', $where);

$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM publikasi p JOIN media_publikasi mp ON mp.id_media = p.id_media WHERE $ws",
    "SELECT p.*, mp.nama_media, mp.issn, mp.jenis_media, mp.peringkat_indeks,
            GROUP_CONCAT(DISTINCT CONCAT(d.nama_dosen, ' (ke-', pp.urutan_penulis, ')') ORDER BY pp.urutan_penulis ASC SEPARATOR '; ') AS daftar_penulis
     FROM publikasi p
     JOIN media_publikasi mp ON mp.id_media = p.id_media
     LEFT JOIN penulis_publikasi pp ON pp.id_publikasi = p.id_publikasi
     LEFT JOIN dosen d ON d.nidn = pp.nidn
     WHERE $ws
     GROUP BY p.id_publikasi
     ORDER BY p.tahun_terbit DESC, p.id_publikasi DESC",
    $params,
    $hal,
    10
);

$mediaList = $pdo->query("SELECT * FROM media_publikasi ORDER BY nama_media")->fetchAll();
$tahunList = $pdo->query("SELECT DISTINCT tahun_terbit FROM publikasi ORDER BY tahun_terbit DESC")->fetchAll(PDO::FETCH_COLUMN);
$jenisList = $pdo->query("SELECT DISTINCT jenis_media FROM media_publikasi ORDER BY jenis_media")->fetchAll(PDO::FETCH_COLUMN);
$indexList = $pdo->query("SELECT DISTINCT peringkat_indeks FROM media_publikasi ORDER BY peringkat_indeks")->fetchAll(PDO::FETCH_COLUMN);
$dosenList = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();

$detailData = null;
if ($detailId > 0) {
    $st = $pdo->prepare("SELECT p.*, mp.nama_media FROM publikasi p JOIN media_publikasi mp ON mp.id_media = p.id_media WHERE p.id_publikasi = ?");
    $st->execute([$detailId]);
    $detailData = $st->fetch();
    if ($detailData) {
        $stP = $pdo->prepare("SELECT pp.*, d.nama_dosen FROM penulis_publikasi pp JOIN dosen d ON d.nidn = pp.nidn WHERE pp.id_publikasi = ? ORDER BY pp.urutan_penulis ASC");
        $stP->execute([$detailId]);
        $detailPenulis = $stP->fetchAll();
    }
}

renderHeader('Publikasi Ilmiah', [['label' => 'Data Akademik'], ['label' => 'Publikasi']], 'publikasi');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Publikasi Ilmiah</h1>
    <p class="page-subtitle">Pengelolaan artikel jurnal nasional/internasional, prosiding, DOI, peringkat indeks (Scopus/Sinta), dan urutan penulis.</p>
  </div>
  <div class="page-actions">
    <a href="index.php?page=hki" class="btn btn-outline"><i data-lucide="award"></i> Lihat Data HKI</a>
    <?php if ($canEdit): ?>
      <button type="button" class="btn btn-outline" onclick="openModal('modalAddMedia')"><i data-lucide="bookmark-plus"></i> Tambah Media</button>
      <button type="button" class="btn btn-primary" onclick="openModal('modalAddPublikasi')"><i data-lucide="plus"></i> Tambah Publikasi</button>
    <?php endif; ?>
  </div>
</div>

<?php if ($detailData): ?>
<div class="card" style="border-color:var(--primary);">
  <div class="card-header" style="background:#f8fbff;">
    <div>
      <span class="badge badge-primary">Kelola Urutan Penulis</span>
      <h3 class="card-title" style="margin-top:4px;"><?= e($detailData['judul_publikasi']) ?></h3>
    </div>
    <a href="index.php?page=publikasi" class="btn btn-outline btn-sm">Tutup</a>
  </div>
  <div class="card-body">
    <table class="data-table" style="margin-bottom:12px;">
      <thead><tr><th>Urutan Penulis</th><th>Nama Dosen</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($detailPenulis as $dp): ?>
          <tr>
            <td><span class="badge badge-gold">Penulis ke-<?= (int)$dp['urutan_penulis'] ?></span></td>
            <td><strong><?= e($dp['nama_dosen']) ?></strong></td>
            <?php if ($canEdit): ?>
              <td>
                <form id="delPenPub_<?= e($dp['nidn']) ?>" method="post" action="index.php?page=publikasi">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_penulis"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_publikasi" value="<?= $detailId ?>"><input type="hidden" name="nidn" value="<?= e($dp['nidn']) ?>">
                  <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPenPub_<?= e($dp['nidn']) ?>', '<?= e($dp['nama_dosen']) ?>')"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($canEdit): ?>
      <form method="post" action="index.php?page=publikasi" style="display:flex;gap:8px;flex-wrap:wrap;">
        <?= csrfField() ?><input type="hidden" name="action" value="add_penulis"><input type="hidden" name="detail_id" value="<?= $detailId ?>"><input type="hidden" name="id_publikasi" value="<?= $detailId ?>">
        <select name="nidn" class="form-select" style="flex:1;min-width:200px;"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select>
        <input type="number" name="urutan_penulis" class="form-control" min="1" max="20" value="1" style="width:130px;" placeholder="Urutan">
        <button type="submit" class="btn btn-primary btn-sm">+ Tambah Penulis</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="publikasi">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari judul publikasi, DOI, atau nama jurnal..." value="<?= e($q) ?>">
  <select name="tahun" class="form-select"><option value="">Semua Tahun</option><?php foreach ($tahunList as $t): ?><option value="<?= $t ?>" <?= $fTahun === (int)$t ? 'selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select>
  <select name="jenis_media" class="form-select"><option value="">Semua Jenis Media</option><?php foreach ($jenisList as $jn): ?><option value="<?= e($jn) ?>" <?= $fJenis === $jn ? 'selected' : '' ?>><?= e($jn) ?></option><?php endforeach; ?></select>
  <select name="peringkat" class="form-select"><option value="">Semua Peringkat Indeks</option><?php foreach ($indexList as $ix): ?><option value="<?= e($ix) ?>" <?= $fIndex === $ix ? 'selected' : '' ?>><?= e($ix) ?></option><?php endforeach; ?></select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=publikasi" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Judul Publikasi</th><th>Tahun</th><th>DOI</th><th>Media Publikasi</th><th>Jenis Media</th><th>Peringkat Indeks</th><th>Penulis</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td style="max-width:280px;"><strong><?= e($r['judul_publikasi']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= e($r['tahun_terbit']) ?></span></td>
            <td><code style="font-size:11.5px;"><?= e($r['doi'] ?: '-') ?></code></td>
            <td><?= e($r['nama_media']) ?></td>
            <td><span class="badge badge-info"><?= e($r['jenis_media']) ?></span></td>
            <td>
              <span class="badge <?= str_contains($r['peringkat_indeks'], 'Scopus') ? 'badge-gold' : 'badge-primary' ?>">
                <?= e($r['peringkat_indeks']) ?>
              </span>
            </td>
            <td style="font-size:12px;max-width:210px;"><?= e($r['daftar_penulis'] ?: '-') ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <a href="index.php?page=publikasi&detail=<?= $r['id_publikasi'] ?>" class="btn btn-outline btn-sm"><i data-lucide="users"></i></a>
                <?php if ($canEdit): ?>
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditPub(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delPub_<?= $r['id_publikasi'] ?>" method="post" action="index.php?page=publikasi">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_publikasi" value="<?= $r['id_publikasi'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPub_<?= $r['id_publikasi'] ?>', '<?= e($r['judul_publikasi']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'publikasi', 'q' => $q, 'tahun' => $fTahun ?: '', 'jenis_media' => $fJenis, 'peringkat' => $fIndex]) ?>
</div>

<?php if ($canEdit): ?>
<div class="modal-backdrop" id="modalAddPublikasi"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Publikasi</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPublikasi')">&times;</button></div>
<form method="post" action="index.php?page=publikasi" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Judul Publikasi <span class="req">*</span></label><textarea name="judul_publikasi" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Terbit</label><input type="number" name="tahun_terbit" class="form-control" value="2026" required></div>
    <div class="form-group"><label>DOI</label><input type="text" name="doi" class="form-control" placeholder="10.xxxx/xxxx"></div>
  </div>
  <div class="form-group"><label>Media Publikasi</label><select name="id_media" class="form-select"><?php foreach ($mediaList as $m): ?><option value="<?= $m['id_media'] ?>"><?= e($m['nama_media'] . ' (' . $m['peringkat_indeks'] . ')') ?></option><?php endforeach; ?></select></div>
  <div class="form-grid">
    <div class="form-group"><label>Penulis Utama (Dosen)</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $dl): ?><option value="<?= e($dl['nidn']) ?>"><?= e($dl['nama_dosen']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Urutan Penulis</label><input type="number" name="urutan_penulis" class="form-control" min="1" value="1" required></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPublikasi')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditPublikasi"><div class="modal-dialog"><div class="modal-header"><h3>Edit Publikasi</h3><button type="button" class="modal-close" onclick="closeModal('modalEditPublikasi')">&times;</button></div>
<form method="post" action="index.php?page=publikasi" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_publikasi" id="editPubId">
<div class="modal-body">
  <div class="form-group"><label>Judul Publikasi</label><textarea name="judul_publikasi" id="editPubJudul" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Terbit</label><input type="number" name="tahun_terbit" id="editPubTahun" class="form-control" required></div>
    <div class="form-group"><label>DOI</label><input type="text" name="doi" id="editPubDoi" class="form-control"></div>
  </div>
  <div class="form-group"><label>Media Publikasi</label><select name="id_media" id="editPubMedia" class="form-select"><?php foreach ($mediaList as $m): ?><option value="<?= $m['id_media'] ?>"><?= e($m['nama_media'] . ' (' . $m['peringkat_indeks'] . ')') ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditPublikasi')">Batal</button><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddMedia"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Media Publikasi</h3><button type="button" class="modal-close" onclick="closeModal('modalAddMedia')">&times;</button></div>
<form method="post" action="index.php?page=publikasi" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_media">
<div class="modal-body">
  <div class="form-group"><label>Nama Jurnal / Prosiding</label><input type="text" name="nama_media" class="form-control" required></div>
  <div class="form-grid">
    <div class="form-group"><label>ISSN / ISBN</label><input type="text" name="issn" class="form-control"></div>
    <div class="form-group"><label>Jenis Media</label><select name="jenis_media" class="form-select"><option>Jurnal Internasional</option><option>Jurnal Nasional</option><option>Prosiding Internasional</option><option>Prosiding Nasional</option><option>Buku</option></select></div>
  </div>
  <div class="form-group"><label>Peringkat Indeks</label><input type="text" name="peringkat_indeks" class="form-control" placeholder="Contoh: Scopus Q1, Sinta 2" required></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddMedia')">Batal</button><button type="submit" class="btn btn-primary">Simpan Media</button></div></form></div></div>

<script>
function openEditPub(r) {
  document.getElementById('editPubId').value = r.id_publikasi;
  document.getElementById('editPubJudul').value = r.judul_publikasi;
  document.getElementById('editPubTahun').value = r.tahun_terbit;
  document.getElementById('editPubDoi').value = r.doi || '';
  document.getElementById('editPubMedia').value = r.id_media;
  openModal('modalEditPublikasi');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
