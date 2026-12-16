<?php
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat mengelola Periode Akreditasi.');
        header('Location: index.php?page=periode');
        exit;
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO periode_akreditasi (nama_periode, tahun_mulai, tahun_selesai, lembaga_akreditasi, id_prodi) VALUES (?, ?, ?, ?, ?)")
                ->execute([trim($_POST['nama_periode']), (int)$_POST['tahun_mulai'], (int)$_POST['tahun_selesai'], trim($_POST['lembaga_akreditasi']), (int)$_POST['id_prodi']]);
            setFlash('success', 'Periode akreditasi berhasil ditambahkan.');
        } elseif ($action === 'update') {
            $pdo->prepare("UPDATE periode_akreditasi SET nama_periode = ?, tahun_mulai = ?, tahun_selesai = ?, lembaga_akreditasi = ?, id_prodi = ? WHERE id_periode = ?")
                ->execute([trim($_POST['nama_periode']), (int)$_POST['tahun_mulai'], (int)$_POST['tahun_selesai'], trim($_POST['lembaga_akreditasi']), (int)$_POST['id_prodi'], (int)$_POST['id_periode']]);
            setFlash('success', 'Periode akreditasi berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM periode_akreditasi WHERE id_periode = ?")->execute([(int)$_POST['id_periode']]);
            setFlash('success', 'Periode akreditasi berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Gagal: Periode akreditasi sedang memiliki dokumen bukti terkait.');
    }
    header('Location: index.php?page=periode');
    exit;
}

$rows = $pdo->query("
    SELECT pa.*, ps.nama_prodi, ps.jenjang,
           (SELECT COUNT(*) FROM dokumen_bukti db WHERE db.id_periode = pa.id_periode) AS jml_dok
    FROM periode_akreditasi pa
    JOIN program_studi ps ON ps.id_prodi = pa.id_prodi
    ORDER BY pa.tahun_selesai DESC, pa.id_periode DESC
")->fetchAll();
$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();

renderHeader('Periode Akreditasi', [['label' => 'Manajemen Data'], ['label' => 'Periode Akreditasi']], 'periode');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Periode Akreditasi</h1>
    <p class="page-subtitle">Siklus dan lembaga akreditasi program studi (LAM INFOKOM, LAMDIK, BAN-PT, SPM UPI).</p>
  </div>
  <?php if (isAdmin()): ?>
    <button type="button" class="btn btn-primary" onclick="openModal('modalAddPeriode')"><i data-lucide="plus"></i> Tambah Periode</button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Nama Periode</th><th>Program Studi</th><th>Rentang Tahun</th><th>Lembaga Akreditasi</th><th>Dokumen Bukti</th><?php if (isAdmin()): ?><th style="text-align:right;">Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['nama_periode']) ?></strong></td>
            <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
            <td><?= e($r['tahun_mulai']) ?> &ndash; <?= e($r['tahun_selesai']) ?></td>
            <td><span class="badge badge-gold"><?= e($r['lembaga_akreditasi']) ?></span></td>
            <td><a href="index.php?page=dokumen&periode=<?= $r['id_periode'] ?>" class="badge badge-primary"><?= (int)$r['jml_dok'] ?> berkas</a></td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <button type="button" class="btn btn-outline btn-sm" onclick='openEditPeriode(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i></button>
                  <form id="delPer_<?= $r['id_periode'] ?>" method="post" action="index.php?page=periode">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_periode" value="<?= $r['id_periode'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPer_<?= $r['id_periode'] ?>', '<?= e($r['nama_periode']) ?>')"><i data-lucide="trash-2"></i></button>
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
<div class="modal-backdrop" id="modalAddPeriode"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Periode Akreditasi</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPeriode')">&times;</button></div>
<form method="post" action="index.php?page=periode" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Nama Periode</label><input type="text" name="nama_periode" class="form-control" required></div>
  <div class="form-grid">
    <div class="form-group"><label>Program Studi</label><select name="id_prodi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Lembaga Akreditasi</label><input type="text" name="lembaga_akreditasi" class="form-control" value="LAM INFOKOM" required></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Mulai</label><input type="number" name="tahun_mulai" class="form-control" value="2025" required></div>
    <div class="form-group"><label>Tahun Selesai</label><input type="number" name="tahun_selesai" class="form-control" value="2030" required></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPeriode')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditPeriode"><div class="modal-dialog"><div class="modal-header"><h3>Edit Periode Akreditasi</h3><button type="button" class="modal-close" onclick="closeModal('modalEditPeriode')">&times;</button></div>
<form method="post" action="index.php?page=periode" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_periode" id="editPerId">
<div class="modal-body">
  <div class="form-group"><label>Nama Periode</label><input type="text" name="nama_periode" id="editPerNama" class="form-control" required></div>
  <div class="form-grid">
    <div class="form-group"><label>Program Studi</label><select name="id_prodi" id="editPerProdi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label>Lembaga Akreditasi</label><input type="text" name="lembaga_akreditasi" id="editPerLembaga" class="form-control" required></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Tahun Mulai</label><input type="number" name="tahun_mulai" id="editPerMulai" class="form-control" required></div>
    <div class="form-group"><label>Tahun Selesai</label><input type="number" name="tahun_selesai" id="editPerSelesai" class="form-control" required></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditPeriode')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>
<script>
function openEditPeriode(r) {
  document.getElementById('editPerId').value = r.id_periode;
  document.getElementById('editPerNama').value = r.nama_periode;
  document.getElementById('editPerProdi').value = r.id_prodi;
  document.getElementById('editPerLembaga').value = r.lembaga_akreditasi;
  document.getElementById('editPerMulai').value = r.tahun_mulai;
  document.getElementById('editPerSelesai').value = r.tahun_selesai;
  openModal('modalEditPeriode');
}
</script>
<?php endif; ?>

<?php renderFooter(); ?>
