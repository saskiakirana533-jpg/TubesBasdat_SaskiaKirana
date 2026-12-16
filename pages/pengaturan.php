<?php
$pdo = getDB();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'change_password') {
            $old = $_POST['old_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            if (strlen($new) < 6) throw new Exception('Password baru minimal 6 karakter.');
            $st = $pdo->prepare("SELECT password_hash FROM pengguna WHERE id_pengguna = ?");
            $st->execute([$user['id_pengguna']]);
            $hash = $st->fetchColumn();
            if (!$hash || !password_verify($old, $hash)) {
                throw new Exception('Password lama tidak sesuai.');
            }
            $pdo->prepare("UPDATE pengguna SET password_hash = ? WHERE id_pengguna = ?")
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id_pengguna']]);
            setFlash('success', 'Password akun berhasil diperbarui.');
        } elseif (isAdmin() && $action === 'add_keahlian') {
            $pdo->prepare("INSERT INTO bidang_keahlian (nama_keahlian) VALUES (?)")->execute([trim($_POST['nama_keahlian'])]);
            setFlash('success', 'Bidang keahlian ditambahkan.');
        } elseif (isAdmin() && $action === 'add_sumber') {
            $pdo->prepare("INSERT INTO sumber_dana (nama_sumber, kategori) VALUES (?, ?)")->execute([trim($_POST['nama_sumber']), $_POST['kategori']]);
            setFlash('success', 'Sumber dana ditambahkan.');
        } elseif (isAdmin() && $action === 'add_pelatihan') {
            $pdo->prepare("INSERT INTO pelatihan (nama_pelatihan, penyelenggara, tahun, durasi_jam) VALUES (?, ?, ?, ?)")
                ->execute([trim($_POST['nama_pelatihan']), trim($_POST['penyelenggara']), (int)$_POST['tahun'], (int)$_POST['durasi_jam']]);
            setFlash('success', 'Data pelatihan master ditambahkan.');
        }
    } catch (Exception $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: index.php?page=pengaturan');
    exit;
}

$tableStats = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$mysqlUser = $pdo->query("SELECT CURRENT_USER()")->fetchColumn();

renderHeader('Pengaturan Sistem', [['label' => 'Pengaturan'], ['label' => 'Pengaturan']], 'pengaturan');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Pengaturan &amp; Referensi Basis Data</h1>
    <p class="page-subtitle">Keamanan akun pengguna, data referensi master, dan status koneksi basis data MySQL.</p>
  </div>
</div>

<div class="charts-grid">
  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Ubah Password Akun</h3></div>
    <div class="card-body">
      <form method="post" action="index.php?page=pengaturan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="change_password">
        <div class="form-group"><label>Username Aktif</label><input type="text" class="form-control" value="<?= e($user['username']) ?> (<?= e($user['peran']) ?>)" disabled></div>
        <div class="form-group"><label>Password Lama</label><input type="password" name="old_password" class="form-control" required></div>
        <div class="form-group"><label>Password Baru</label><input type="password" name="new_password" class="form-control" minlength="6" required></div>
        <button type="submit" class="btn btn-primary"><i data-lucide="key-round"></i> Perbarui Password</button>
      </form>
    </div>
  </div>

  <div class="card col-span-6" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Status Basis Data SIMPATI UPI</h3></div>
    <div class="card-body">
      <table class="data-table">
        <tr><th>Nama Basis Data</th><td><code><?= e(DB_NAME) ?></code></td></tr>
        <tr><th>User Koneksi Aplikasi</th><td><span class="badge badge-success"><?= e($mysqlUser) ?></span> (Non-Root)</td></tr>
        <tr><th>Total Tabel Entitas</th><td><strong><?= count($tableStats) ?> Tabel</strong> (3NF + 10 Tabel Relasi M:N)</td></tr>
        <tr><th>Objek Tambahan</th><td>5 Views, 2 Triggers (BKD), 1 Stored Procedure</td></tr>
      </table>
    </div>
  </div>
</div>

<?php if (isAdmin()): ?>
<div class="charts-grid" style="margin-top:20px;">
  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Tambah Bidang Keahlian</h3></div>
    <div class="card-body">
      <form method="post" action="index.php?page=pengaturan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_keahlian">
        <div class="form-group"><label>Nama Bidang Keahlian</label><input type="text" name="nama_keahlian" class="form-control" required></div>
        <button type="submit" class="btn btn-navy btn-sm">+ Tambah Keahlian</button>
      </form>
    </div>
  </div>

  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Tambah Sumber Dana</h3></div>
    <div class="card-body">
      <form method="post" action="index.php?page=pengaturan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_sumber">
        <div class="form-group"><label>Nama Sumber Dana</label><input type="text" name="nama_sumber" class="form-control" required></div>
        <div class="form-group"><label>Kategori</label><select name="kategori" class="form-select"><option>Internal PT</option><option>Pemerintah / Kemendikbudristek</option><option>Industri / Swasta</option><option>Luar Negeri</option><option>Mandiri</option></select></div>
        <button type="submit" class="btn btn-navy btn-sm">+ Tambah Sumber Dana</button>
      </form>
    </div>
  </div>

  <div class="card col-span-4" style="margin-bottom:0;">
    <div class="card-header"><h3 class="card-title">Tambah Master Pelatihan</h3></div>
    <div class="card-body">
      <form method="post" action="index.php?page=pengaturan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_pelatihan">
        <div class="form-group"><label>Nama Pelatihan</label><input type="text" name="nama_pelatihan" class="form-control" required></div>
        <div class="form-group"><label>Penyelenggara</label><input type="text" name="penyelenggara" class="form-control" required></div>
        <div class="form-grid">
          <div class="form-group"><label>Tahun</label><input type="number" name="tahun" class="form-control" value="2026" required></div>
          <div class="form-group"><label>Durasi (JP)</label><input type="number" name="durasi_jam" class="form-control" value="24" required></div>
        </div>
        <button type="submit" class="btn btn-navy btn-sm">+ Tambah Pelatihan</button>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
