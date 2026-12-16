<?php
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat mengelola data mahasiswa.');
        header('Location: index.php?page=mahasiswa');
        exit;
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO mahasiswa (nim, nama_mahasiswa, angkatan, id_prodi) VALUES (?, ?, ?, ?)")
                ->execute([trim($_POST['nim']), trim($_POST['nama_mahasiswa']), (int)$_POST['angkatan'], (int)$_POST['id_prodi']]);
            setFlash('success', 'Data mahasiswa berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE mahasiswa SET nama_mahasiswa = ?, angkatan = ?, id_prodi = ? WHERE nim = ?")
                ->execute([trim($_POST['nama_mahasiswa']), (int)$_POST['angkatan'], (int)$_POST['id_prodi'], trim($_POST['nim'])]);
            setFlash('success', 'Data mahasiswa berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM mahasiswa WHERE nim = ?")->execute([trim($_POST['nim'])]);
            setFlash('success', 'Data mahasiswa berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=mahasiswa');
    exit;
}

$q = trim($_GET['q'] ?? '');
$fProdi = (int)($_GET['prodi'] ?? 0);
$hal = (int)($_GET['hal'] ?? 1);
$w = ['1=1']; $p = [];
if ($q !== '') { $w[] = "(m.nim LIKE ? OR m.nama_mahasiswa LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; }
if ($fProdi > 0) { $w[] = "m.id_prodi = ?"; $p[] = $fProdi; }
$ws = implode(' AND ', $w);

$pg = paginateQuery($pdo,
    "SELECT COUNT(*) FROM mahasiswa m WHERE $ws",
    "SELECT m.*, ps.nama_prodi, ps.jenjang FROM mahasiswa m JOIN program_studi ps ON ps.id_prodi = m.id_prodi WHERE $ws ORDER BY m.angkatan DESC, m.nim",
    $p, $hal, 10
);
$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();

renderHeader('Data Mahasiswa', [['label' => 'Manajemen Data'], ['label' => 'Mahasiswa']], 'mahasiswa');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Data Mahasiswa</h1>
    <p class="page-subtitle">Master data mahasiswa yang terlibat dalam tugas akhir dan penelitian dosen.</p>
  </div>
  <?php if (isAdmin()): ?>
    <button type="button" class="btn btn-primary" onclick="openModal('modalAddMhsMain')"><i data-lucide="plus"></i> Tambah Mahasiswa</button>
  <?php endif; ?>
</div>

<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="mahasiswa">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari NIM atau nama mahasiswa..." value="<?= e($q) ?>">
  <select name="prodi" class="form-select"><option value="">Semua Program Studi</option><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>" <?= $fProdi === (int)$pr['id_prodi'] ? 'selected' : '' ?>><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <a href="index.php?page=mahasiswa" class="btn btn-outline">Reset</a>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>NIM</th><th>Nama Mahasiswa</th><th>Angkatan</th><th>Program Studi</th><?php if (isAdmin()): ?><th style="text-align:right;">Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($pg['rows'] as $i => $r): ?>
          <tr>
            <td><?= $pg['startRow'] + $i ?></td>
            <td><code><?= e($r['nim']) ?></code></td>
            <td><strong><?= e($r['nama_mahasiswa']) ?></strong></td>
            <td><span class="badge badge-neutral"><?= e($r['angkatan']) ?></span></td>
            <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditMhs(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delMhsMain_<?= e($r['nim']) ?>" method="post" action="index.php?page=mahasiswa">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="nim" value="<?= e($r['nim']) ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delMhsMain_<?= e($r['nim']) ?>', '<?= e($r['nama_mahasiswa']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'mahasiswa', 'q' => $q, 'prodi' => $fProdi ?: '']) ?>
</div>

<?php if (isAdmin()): ?>
<div class="modal-backdrop" id="modalAddMhsMain"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Mahasiswa</h3><button type="button" class="modal-close" onclick="closeModal('modalAddMhsMain')">&times;</button></div>
<form method="post" action="index.php?page=mahasiswa" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-grid"><div class="form-group"><label>NIM</label><input type="text" name="nim" class="form-control" required></div><div class="form-group"><label>Angkatan</label><input type="number" name="angkatan" class="form-control" value="2025" required></div></div>
  <div class="form-group"><label>Nama Mahasiswa</label><input type="text" name="nama_mahasiswa" class="form-control" required></div>
  <div class="form-group"><label>Program Studi</label><select name="id_prodi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddMhsMain')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditMhsMain"><div class="modal-dialog"><div class="modal-header"><h3>Edit Mahasiswa</h3><button type="button" class="modal-close" onclick="closeModal('modalEditMhsMain')">&times;</button></div>
<form method="post" action="index.php?page=mahasiswa" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="nim" id="editMhsNim">
<div class="modal-body">
  <div class="form-grid"><div class="form-group"><label>NIM</label><input type="text" id="editMhsNimView" class="form-control" disabled></div><div class="form-group"><label>Angkatan</label><input type="number" name="angkatan" id="editMhsAngkatan" class="form-control" required></div></div>
  <div class="form-group"><label>Nama Mahasiswa</label><input type="text" name="nama_mahasiswa" id="editMhsNama" class="form-control" required></div>
  <div class="form-group"><label>Program Studi</label><select name="id_prodi" id="editMhsProdi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditMhsMain')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>
<script>
function openEditMhs(r) {
  document.getElementById('editMhsNim').value = r.nim;
  document.getElementById('editMhsNimView').value = r.nim;
  document.getElementById('editMhsNama').value = r.nama_mahasiswa;
  document.getElementById('editMhsAngkatan').value = r.angkatan;
  document.getElementById('editMhsProdi').value = r.id_prodi;
  openModal('modalEditMhsMain');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
