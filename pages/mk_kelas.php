<?php
// Halaman Manajemen Data: Mata Kuliah & Kelas
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!isAdmin()) {
        setFlash('error', 'Hanya Admin Prodi yang dapat mengelola mata kuliah dan kelas.');
        header('Location: index.php?page=mk_kelas');
        exit;
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_mk') {
            $pdo->prepare("INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, id_prodi) VALUES (?, ?, ?, ?)")
                ->execute([trim($_POST['kode_mk']), trim($_POST['nama_mk']), (int)$_POST['sks'], (int)$_POST['id_prodi']]);
            setFlash('success', 'Mata kuliah berhasil ditambahkan.');
        } elseif ($action === 'del_mk') {
            $pdo->prepare("DELETE FROM mata_kuliah WHERE kode_mk = ?")->execute([trim($_POST['kode_mk'])]);
            setFlash('success', 'Mata kuliah berhasil dihapus.');
        } elseif ($action === 'add_kelas') {
            $pdo->prepare("INSERT INTO kelas (nama_kelas, jumlah_mahasiswa, kode_mk, id_ta) VALUES (?, ?, ?, ?)")
                ->execute([trim($_POST['nama_kelas']), (int)$_POST['jumlah_mahasiswa'], trim($_POST['kode_mk']), (int)$_POST['id_ta']]);
            setFlash('success', 'Kelas berhasil dibuka.');
        } elseif ($action === 'del_kelas') {
            $pdo->prepare("DELETE FROM kelas WHERE id_kelas = ?")->execute([(int)$_POST['id_kelas']]);
            setFlash('success', 'Kelas berhasil dihapus.');
        }
    } catch (PDOException $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=mk_kelas');
    exit;
}

$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();
$taList    = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id_ta DESC")->fetchAll();
$mkRows    = $pdo->query("SELECT mk.*, ps.nama_prodi, ps.jenjang FROM mata_kuliah mk JOIN program_studi ps ON ps.id_prodi = mk.id_prodi ORDER BY mk.kode_mk")->fetchAll();
$kelasRows = $pdo->query("
    SELECT k.*, mk.nama_mk, mk.sks, ta.tahun_ajaran, ta.semester,
           GROUP_CONCAT(d.nama_dosen SEPARATOR '; ') AS pengampu
    FROM kelas k
    JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk
    JOIN tahun_akademik ta ON ta.id_ta = k.id_ta
    LEFT JOIN pengampu_kelas pk ON pk.id_kelas = k.id_kelas
    LEFT JOIN dosen d ON d.nidn = pk.nidn
    GROUP BY k.id_kelas
    ORDER BY ta.id_ta DESC, mk.kode_mk
")->fetchAll();

renderHeader('Mata Kuliah dan Kelas', [['label' => 'Manajemen Data'], ['label' => 'Mata Kuliah dan Kelas']], 'mk_kelas');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Mata Kuliah dan Kelas</h1>
    <p class="page-subtitle">Master kurikulum mata kuliah dan kelas perkuliahan per tahun akademik.</p>
  </div>
  <div class="page-actions">
    <a href="index.php?page=pendidikan&sub=pengampu" class="btn btn-outline"><i data-lucide="user-check"></i> Kelola Pengampu Kelas</a>
    <?php if (isAdmin()): ?>
      <button type="button" class="btn btn-outline" onclick="openModal('modalAddMk2')"><i data-lucide="plus"></i> Tambah MK</button>
      <button type="button" class="btn btn-primary" onclick="openModal('modalAddKelas2')"><i data-lucide="plus"></i> Buka Kelas</button>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Daftar Mata Kuliah (<?= count($mkRows) ?>)</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Kode MK</th><th>Nama Mata Kuliah</th><th>SKS</th><th>Program Studi</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($mkRows as $r): ?>
          <tr>
            <td><code><?= e($r['kode_mk']) ?></code></td>
            <td><strong><?= e($r['nama_mk']) ?></strong></td>
            <td><?= (int)$r['sks'] ?> SKS</td>
            <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
            <?php if (isAdmin()): ?>
              <td>
                <form id="delMk2_<?= e($r['kode_mk']) ?>" method="post" action="index.php?page=mk_kelas">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_mk"><input type="hidden" name="kode_mk" value="<?= e($r['kode_mk']) ?>">
                  <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delMk2_<?= e($r['kode_mk']) ?>', '<?= e($r['nama_mk']) ?>')"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title">Daftar Kelas Perkuliahan (<?= count($kelasRows) ?>)</h3></div>
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>Tahun Akademik</th><th>Mata Kuliah</th><th>Kelas</th><th>Mhs</th><th>Dosen Pengampu</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
      <tbody>
        <?php foreach ($kelasRows as $r): ?>
          <tr>
            <td><?= e($r['tahun_ajaran'] . ' ' . $r['semester']) ?></td>
            <td><code><?= e($r['kode_mk']) ?></code> <strong><?= e($r['nama_mk']) ?></strong></td>
            <td><span class="badge badge-primary"><?= e($r['nama_kelas']) ?></span></td>
            <td><?= (int)$r['jumlah_mahasiswa'] ?></td>
            <td style="font-size:12px;"><?= e($r['pengampu'] ?: '-') ?></td>
            <?php if (isAdmin()): ?>
              <td>
                <form id="delKls2_<?= $r['id_kelas'] ?>" method="post" action="index.php?page=mk_kelas">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_kelas"><input type="hidden" name="id_kelas" value="<?= $r['id_kelas'] ?>">
                  <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delKls2_<?= $r['id_kelas'] ?>', '<?= e($r['nama_mk'] . ' ' . $r['nama_kelas']) ?>')"><i data-lucide="trash-2"></i></button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (isAdmin()): ?>
<div class="modal-backdrop" id="modalAddMk2"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Mata Kuliah</h3><button type="button" class="modal-close" onclick="closeModal('modalAddMk2')">&times;</button></div>
<form method="post" action="index.php?page=mk_kelas" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_mk">
<div class="modal-body">
  <div class="form-grid"><div class="form-group"><label>Kode MK</label><input type="text" name="kode_mk" class="form-control" required></div><div class="form-group"><label>SKS</label><input type="number" name="sks" class="form-control" value="3" required></div></div>
  <div class="form-group"><label>Nama Mata Kuliah</label><input type="text" name="nama_mk" class="form-control" required></div>
  <div class="form-group"><label>Program Studi</label><select name="id_prodi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddMk2')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddKelas2"><div class="modal-dialog"><div class="modal-header"><h3>Buka Kelas</h3><button type="button" class="modal-close" onclick="closeModal('modalAddKelas2')">&times;</button></div>
<form method="post" action="index.php?page=mk_kelas" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_kelas">
<div class="modal-body">
  <div class="form-group"><label>Mata Kuliah</label><select name="kode_mk" class="form-select"><?php foreach ($mkRows as $m): ?><option value="<?= e($m['kode_mk']) ?>"><?= e($m['kode_mk'] . ' - ' . $m['nama_mk']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Tahun Akademik</label><select name="id_ta" class="form-select"><?php foreach ($taList as $t): ?><option value="<?= $t['id_ta'] ?>"><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option><?php endforeach; ?></select></div>
  <div class="form-grid"><div class="form-group"><label>Nama Kelas</label><input type="text" name="nama_kelas" class="form-control" required></div><div class="form-group"><label>Jumlah Mahasiswa</label><input type="number" name="jumlah_mahasiswa" class="form-control" value="35" required></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddKelas2')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>
<?php endif; ?>

<?php renderFooter(); ?>
