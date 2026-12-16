<?php
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat mengelola Tahun Akademik.');
        header('Location: index.php?page=tahun_akademik');
        exit;
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $pdo->prepare("INSERT INTO tahun_akademik (tahun_ajaran, semester) VALUES (?, ?)")->execute([trim($_POST['tahun_ajaran']), $_POST['semester']]);
            setFlash('success', 'Tahun akademik berhasil ditambahkan.');
        } elseif ($action === 'delete') {
            $pdo->prepare("DELETE FROM tahun_akademik WHERE id_ta = ?")->execute([(int)$_POST['id_ta']]);
            setFlash('success', 'Tahun akademik berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Gagal: Data tahun akademik sudah ada atau sedang digunakan pada kelas/BKD.');
    }
    header('Location: index.php?page=tahun_akademik');
    exit;
}

$rows = $pdo->query("
    SELECT ta.*,
           (SELECT COUNT(*) FROM kelas k WHERE k.id_ta = ta.id_ta) AS jml_kelas,
           (SELECT COUNT(*) FROM beban_kerja_dosen b WHERE b.id_ta = ta.id_ta) AS jml_bkd
    FROM tahun_akademik ta
    ORDER BY ta.id_ta DESC
")->fetchAll();

renderHeader('Tahun Akademik', [['label' => 'Manajemen Data'], ['label' => 'Tahun Akademik']], 'tahun_akademik');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Tahun Akademik</h1>
    <p class="page-subtitle">Pengaturan tahun ajaran dan semester untuk pembukaan kelas dan rekapitulasi Beban Kerja Dosen.</p>
  </div>
  <?php if (isAdmin()): ?>
    <button type="button" class="btn btn-primary" onclick="openModal('modalAddTaMain')"><i data-lucide="plus"></i> Tambah Tahun Akademik</button>
  <?php endif; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Tahun Ajaran</th><th>Semester</th><th>Kelas Dibuka</th><th>Rekap BKD</th><?php if (isAdmin()): ?><th style="text-align:right;">Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($r['tahun_ajaran']) ?></strong></td>
            <td><span class="badge badge-primary"><?= e($r['semester']) ?></span></td>
            <td><?= (int)$r['jml_kelas'] ?> kelas</td>
            <td><?= (int)$r['jml_bkd'] ?> dosen</td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <form id="delTaMain_<?= $r['id_ta'] ?>" method="post" action="index.php?page=tahun_akademik">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_ta" value="<?= $r['id_ta'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delTaMain_<?= $r['id_ta'] ?>', '<?= e($r['tahun_ajaran'] . ' ' . $r['semester']) ?>')"><i data-lucide="trash-2"></i></button>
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
<div class="modal-backdrop" id="modalAddTaMain"><div class="modal-dialog modal-sm"><div class="modal-header"><h3>Tambah Tahun Akademik</h3><button type="button" class="modal-close" onclick="closeModal('modalAddTaMain')">&times;</button></div>
<form method="post" action="index.php?page=tahun_akademik" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-group"><label>Tahun Ajaran</label><input type="text" name="tahun_ajaran" class="form-control" placeholder="2026/2027" required></div>
  <div class="form-group"><label>Semester</label><select name="semester" class="form-select"><option>Ganjil</option><option>Genap</option><option>Pendek</option></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddTaMain')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>
<?php endif; ?>

<?php renderFooter(); ?>
