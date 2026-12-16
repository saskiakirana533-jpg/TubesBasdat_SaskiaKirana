<?php
requireRole(['Admin Prodi']);
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create') {
            $nidn = trim($_POST['nidn'] ?? '') ?: null;
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO pengguna (username, password_hash, peran, nidn) VALUES (?, ?, ?, ?)")
                ->execute([trim($_POST['username']), $hash, $_POST['peran'], $nidn]);
            setFlash('success', 'Akun pengguna baru berhasil dibuat.');
        } elseif ($action === 'update') {
            $id = (int)$_POST['id_pengguna'];
            $nidn = trim($_POST['nidn'] ?? '') ?: null;
            if (!empty($_POST['password'])) {
                $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE pengguna SET username = ?, password_hash = ?, peran = ?, nidn = ? WHERE id_pengguna = ?")
                    ->execute([trim($_POST['username']), $hash, $_POST['peran'], $nidn, $id]);
            } else {
                $pdo->prepare("UPDATE pengguna SET username = ?, peran = ?, nidn = ? WHERE id_pengguna = ?")
                    ->execute([trim($_POST['username']), $_POST['peran'], $nidn, $id]);
            }
            setFlash('success', 'Data pengguna berhasil diperbarui.');
        } elseif ($action === 'delete') {
            $id = (int)$_POST['id_pengguna'];
            if ($id === (int)currentUser()['id_pengguna']) {
                throw new Exception('Tidak dapat menghapus akun yang sedang aktif digunakan.');
            }
            $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = ?")->execute([$id]);
            setFlash('success', 'Akun pengguna berhasil dihapus.');
        }
    } catch (Exception $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }
    header('Location: index.php?page=pengguna');
    exit;
}

$rows = $pdo->query("
    SELECT p.id_pengguna, p.username, p.peran, p.nidn, d.nama_dosen, d.email
    FROM pengguna p
    LEFT JOIN dosen d ON d.nidn = p.nidn
    ORDER BY FIELD(p.peran, 'Admin Prodi', 'Pimpinan Prodi / Tim Mutu', 'Dosen'), p.username
")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();

renderHeader('Manajemen Pengguna', [['label' => 'Pengaturan'], ['label' => 'Manajemen Pengguna']], 'pengguna');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Manajemen Pengguna</h1>
    <p class="page-subtitle">Pengelolaan akun login, penetapan role (Admin Prodi, Dosen, Pimpinan Prodi / Tim Mutu), dan tautan NIDN.</p>
  </div>
  <button type="button" class="btn btn-primary" onclick="openModal('modalAddUser')"><i data-lucide="user-plus"></i> Tambah Pengguna</button>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead><tr><th>No</th><th>Username</th><th>Peran (Role)</th><th>Tertaut Dosen</th><th>Email</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><code><?= e($r['username']) ?></code></td>
            <td>
              <span class="badge <?= $r['peran'] === 'Admin Prodi' ? 'badge-gold' : ($r['peran'] === 'Dosen' ? 'badge-primary' : 'badge-info') ?>">
                <?= e($r['peran']) ?>
              </span>
            </td>
            <td><?= $r['nama_dosen'] ? '<strong>' . e($r['nama_dosen']) . '</strong> (<code>' . e($r['nidn']) . '</code>)' : '<span style="color:var(--text-secondary);">-</span>' ?></td>
            <td><?= e($r['email'] ?: '-') ?></td>
            <td>
              <div class="td-actions" style="justify-content:flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick='openEditUser(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i data-lucide="pencil"></i> Edit</button>
                <?php if ((int)$r['id_pengguna'] !== (int)currentUser()['id_pengguna']): ?>
                  <form id="delUsr_<?= $r['id_pengguna'] ?>" method="post" action="index.php?page=pengguna">
                    <?= csrfField() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id_pengguna" value="<?= $r['id_pengguna'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delUsr_<?= $r['id_pengguna'] ?>', '<?= e($r['username']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-backdrop" id="modalAddUser"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Pengguna Baru</h3><button type="button" class="modal-close" onclick="closeModal('modalAddUser')">&times;</button></div>
<form method="post" action="index.php?page=pengguna" data-loading><?= csrfField() ?><input type="hidden" name="action" value="create">
<div class="modal-body">
  <div class="form-grid">
    <div class="form-group"><label>Username <span class="req">*</span></label><input type="text" name="username" class="form-control" required></div>
    <div class="form-group"><label>Password <span class="req">*</span></label><input type="password" name="password" class="form-control" required minlength="6"></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Peran</label><select name="peran" class="form-select"><option>Dosen</option><option>Admin Prodi</option><option>Pimpinan Prodi / Tim Mutu</option></select></div>
    <div class="form-group"><label>Tautkan ke Dosen (Opsional)</label><select name="nidn" class="form-select"><option value="">-- Tidak tertaut --</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddUser')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalEditUser"><div class="modal-dialog"><div class="modal-header"><h3>Edit Pengguna</h3><button type="button" class="modal-close" onclick="closeModal('modalEditUser')">&times;</button></div>
<form method="post" action="index.php?page=pengguna" data-loading><?= csrfField() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id_pengguna" id="editUsrId">
<div class="modal-body">
  <div class="form-grid">
    <div class="form-group"><label>Username</label><input type="text" name="username" id="editUsrName" class="form-control" required></div>
    <div class="form-group"><label>Password Baru (Kosongkan jika tetap)</label><input type="password" name="password" class="form-control" minlength="6"></div>
  </div>
  <div class="form-grid">
    <div class="form-group"><label>Peran</label><select name="peran" id="editUsrRole" class="form-select"><option>Dosen</option><option>Admin Prodi</option><option>Pimpinan Prodi / Tim Mutu</option></select></div>
    <div class="form-group"><label>Tautkan ke Dosen</label><select name="nidn" id="editUsrNidn" class="form-select"><option value="">-- Tidak tertaut --</option><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
  </div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalEditUser')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<script>
function openEditUser(r) {
  document.getElementById('editUsrId').value = r.id_pengguna;
  document.getElementById('editUsrName').value = r.username;
  document.getElementById('editUsrRole').value = r.peran;
  document.getElementById('editUsrNidn').value = r.nidn || '';
  openModal('modalEditUser');
}
</script>

<?php renderFooter(); ?>
