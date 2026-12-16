<?php
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat mengelola Program Studi.');
        header('Location: index.php?page=prodi');
        exit;
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO program_studi (nama_prodi, jenjang) VALUES (?, ?)")->execute([trim($_POST['nama_prodi']), $_POST['jenjang']]);
            setFlash('success', 'Program studi berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE program_studi SET nama_prodi = ?, jenjang = ? WHERE id_prodi = ?")->execute([trim($_POST['nama_prodi']), $_POST['jenjang'], (int)$_POST['id_prodi']]);
            setFlash('success', 'Program studi berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM program_studi WHERE id_prodi = ?")->execute([(int)$_POST['id_prodi']]);
            setFlash('success', 'Program studi berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Gagal: Program studi sedang digunakan oleh data dosen/mahasiswa/mata kuliah.');
    }
    header('Location: index.php?page=prodi');
    exit;
}

$rows = $pdo->query("
    SELECT ps.*,
           (SELECT COUNT(*) FROM dosen d WHERE d.id_prodi = ps.id_prodi) AS jml_dosen,
           (SELECT COUNT(*) FROM mahasiswa m WHERE m.id_prodi = ps.id_prodi) AS jml_mhs,
           (SELECT COUNT(*) FROM mata_kuliah mk WHERE mk.id_prodi = ps.id_prodi) AS jml_mk
    FROM program_studi ps
    ORDER BY ps.jenjang, ps.nama_prodi
")->fetchAll();

renderHeader('Program Studi', [['label' => 'Manajemen Data'], ['label' => 'Program Studi']], 'prodi');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Program Studi</h1>
    <p class="page-subtitle">Master data program studi di lingkungan FPMIPA UPI beserta ringkasan jumlah dosen, mahasiswa, dan mata kuliah.</p>
  </div>
  <?php if (isAdmin()): ?>
    <button type="button" class="btn btn-primary" onclick="openModal('modalAddProdi')"><i data-lucide="plus"></i> Tambah Program Studi</button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Nama Program Studi</th><th>Jenjang</th><th>Jumlah Dosen</th><th>Jumlah Mahasiswa</th><th>Jumlah MK</th><?php if (isAdmin()): ?><th style="text-align:right;">Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['nama_prodi']) ?></strong></td>
            <td><span class="badge badge-primary"><?= e($r['jenjang']) ?></span></td>
            <td><?= (int)$r['jml_dosen'] ?> dosen</td>
            <td><?= (int)$r['jml_mhs'] ?> mhs</td>
            <td><?= (int)$r['jml_mk'] ?> MK</td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditProdi(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delProdi_<?= $r['id_prodi'] ?>" method="post" action="index.php?page=prodi">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_prodi" value="<?= $r['id_prodi'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delProdi_<?= $r['id_prodi'] ?>', '<?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (isAdmin()): ?>
<div class="modal-backdrop" id="modalAddProdi"><div class="modal-dialog modal-sm"><div class="modal-header"><h3>Tambah Program Studi</h3><button type="button" class="modal-close" onclick="closeModal('modalAddProdi')">&times;</button></div>
<form method="post" action="index.php?page=prodi" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Nama Program Studi</label><input type="text" name="nama_prodi" class="form-control" required></div>
  <div class="form-group"><label>Jenjang</label><select name="jenjang" class="form-select"><option>S1</option><option>S2</option><option>S3</option><option>D3</option><option>D4</option><option>Profesi</option></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddProdi')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditProdi"><div class="modal-dialog modal-sm"><div class="modal-header"><h3>Edit Program Studi</h3><button type="button" class="modal-close" onclick="closeModal('modalEditProdi')">&times;</button></div>
<form method="post" action="index.php?page=prodi" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_prodi" id="editProdiId">
<div class="modal-body">
  <div class="form-group"><label>Nama Program Studi</label><input type="text" name="nama_prodi" id="editProdiNama" class="form-control" required></div>
  <div class="form-group"><label>Jenjang</label><select name="jenjang" id="editProdiJenjang" class="form-select"><option>S1</option><option>S2</option><option>S3</option><option>D3</option><option>D4</option><option>Profesi</option></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditProdi')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<script>
function openEditProdi(r) {
  document.getElementById('editProdiId').value = r.id_prodi;
  document.getElementById('editProdiNama').value = r.nama_prodi;
  document.getElementById('editProdiJenjang').value = r.jenjang;
  openModal('modalEditProdi');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
