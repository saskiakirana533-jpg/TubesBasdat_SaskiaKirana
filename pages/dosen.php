<?php
$pdo = getDB();

// Handle POST CRUD (Admin Prodi untuk tambah/hapus, Admin atau Dosen ybs untuk edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        if (!isAdmin()) {
            setFlash('error', 'Hanya Admin Prodi yang dapat menambah dosen baru.');
            header('Location: index.php?page=dosen');
            exit;
        }
        $nidn   = trim($_POST['nidn'] ?? '');
        $nama   = trim($_POST['nama_dosen'] ?? '');
        $status = trim($_POST['status_kepegawaian'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $prodi  = (int)($_POST['id_prodi'] ?? 0);

        if ($nidn === '' || $nama === '' || $email === '' || $prodi <= 0) {
            setFlash('error', 'Semua kolom wajib diisi dengan benar.');
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO dosen (nidn, nama_dosen, status_kepegawaian, email, id_prodi) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nidn, $nama, $status, $email, $prodi]);
                setFlash('success', "Data dosen \"$nama\" berhasil ditambahkan.");
            } catch (PDOException $e) {
                setFlash('error', 'Gagal menambah dosen: NIDN atau email sudah terdaftar.');
            }
        }
        header('Location: index.php?page=dosen');
        exit;
    }

    if ($action === 'update') {
        $nidn   = trim($_POST['nidn'] ?? '');
        if (!canEditDosen($nidn)) {
            setFlash('error', 'Anda tidak memiliki izin mengubah data dosen ini.');
            header('Location: index.php?page=dosen');
            exit;
        }
        $nama   = trim($_POST['nama_dosen'] ?? '');
        $status = trim($_POST['status_kepegawaian'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $prodi  = (int)($_POST['id_prodi'] ?? 0);
        try {
            $stmt = $pdo->prepare("UPDATE dosen SET nama_dosen = ?, status_kepegawaian = ?, email = ?, id_prodi = ? WHERE nidn = ?");
            $stmt->execute([$nama, $status, $email, $prodi, $nidn]);
            setFlash('success', "Profil dosen \"$nama\" berhasil diperbarui.");
        } catch (PDOException $e) {
            setFlash('error', 'Gagal memperbarui data dosen: ' . $e->getMessage());
        }
        header('Location: index.php?page=dosen');
        exit;
    }

    if ($action === 'delete') {
        if (!isAdmin()) {
            setFlash('error', 'Hanya Admin Prodi yang dapat menghapus data dosen.');
            header('Location: index.php?page=dosen');
            exit;
        }
        $nidn = trim($_POST['nidn'] ?? '');
        try {
            $stmt = $pdo->prepare("DELETE FROM dosen WHERE nidn = ?");
            $stmt->execute([$nidn]);
            setFlash('success', 'Data dosen beserta entitas turunannya berhasil dihapus.');
        } catch (PDOException $e) {
            setFlash('error', 'Gagal menghapus dosen.');
        }
        header('Location: index.php?page=dosen');
        exit;
    }
}

// Filters
$q       = trim($_GET['q'] ?? '');
$fProdi  = (int)($_GET['prodi'] ?? 0);
$fJab    = trim($_GET['jabfung'] ?? '');
$fStatus = trim($_GET['status'] ?? '');
$hal     = (int)($_GET['hal'] ?? 1);

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(v.nidn LIKE ? OR v.nama_dosen LIKE ? OR v.email LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}
if ($fProdi > 0) {
    $where[] = "v.id_prodi = ?";
    $params[] = $fProdi;
}
if ($fJab !== '') {
    $where[] = "v.jabatan_fungsional_terakhir = ?";
    $params[] = $fJab;
}
if ($fStatus !== '') {
    $where[] = "v.status_kepegawaian = ?";
    $params[] = $fStatus;
}

$whereSql = implode(' AND ', $where);
$pg = paginateQuery(
    $pdo,
    "SELECT COUNT(*) FROM v_profil_lengkap_dosen v WHERE $whereSql",
    "SELECT * FROM v_profil_lengkap_dosen v WHERE $whereSql ORDER BY v.nama_dosen ASC",
    $params,
    $hal,
    10
);

$prodiList   = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();
$jabfungList = $pdo->query("SELECT * FROM jabatan_fungsional ORDER BY angka_kredit_min")->fetchAll();
$totalDosen  = (int)$pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();

renderHeader('Data Dosen', [['label' => 'Data Akademik'], ['label' => 'Data Dosen']], 'dosen');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Data Dosen</h1>
    <p class="page-subtitle">Pengelolaan profil dosen, jabatan fungsional, riwayat pendidikan, dan keahlian program studi. Total: <strong><?= $totalDosen ?></strong> dosen.</p>
  </div>
  <div class="page-actions">
    <?php if (isAdmin()): ?>
      <button type="button" class="btn btn-primary" onclick="openModal('modalTambahDosen')">
        <i data-lucide="user-plus"></i> Tambah Dosen
      </button>
    <?php endif; ?>
  </div>
</div>

<!-- Filter & Search -->
<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="dosen">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:200px;" placeholder="Cari NIDN, nama dosen, atau email..." value="<?= e($q) ?>">
  <select name="prodi" class="form-select">
    <option value="">Semua Program Studi</option>
    <?php foreach ($prodiList as $pr): ?>
      <option value="<?= $pr['id_prodi'] ?>" <?= $fProdi === (int)$pr['id_prodi'] ? 'selected' : '' ?>>
        <?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="jabfung" class="form-select">
    <option value="">Semua Jabatan Fungsional</option>
    <?php foreach ($jabfungList as $jf): ?>
      <option value="<?= e($jf['nama_jabfung']) ?>" <?= $fJab === $jf['nama_jabfung'] ? 'selected' : '' ?>>
        <?= e($jf['nama_jabfung']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="status" class="form-select">
    <option value="">Semua Status Kepegawaian</option>
    <?php foreach (['Dosen Tetap PNS', 'Dosen Tetap Non-PNS', 'PPPK', 'Dosen Tidak Tetap'] as $st): ?>
      <option value="<?= e($st) ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="search"></i> Filter</button>
  <?php if ($q !== '' || $fProdi > 0 || $fJab !== '' || $fStatus !== ''): ?>
    <a href="index.php?page=dosen" class="btn btn-outline">Reset</a>
  <?php endif; ?>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:45px;">No</th>
          <th>NIDN</th>
          <th>Nama Dosen</th>
          <th>Program Studi</th>
          <th>Jabatan Fungsional</th>
          <th>Jenjang Pendidikan</th>
          <th>Status Kepegawaian</th>
          <th style="text-align:right;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pg['rows'])): ?>
          <tr>
            <td colspan="8">
              <div class="empty-state">
                <i data-lucide="users"></i>
                <h4>Data dosen tidak ditemukan</h4>
                <p>Sesuaikan kata kunci pencarian atau filter yang dipilih.</p>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($pg['rows'] as $idx => $row): ?>
            <tr>
              <td><?= $pg['startRow'] + $idx ?></td>
              <td><code><?= e($row['nidn']) ?></code></td>
              <td>
                <a href="index.php?page=dosen_detail&nidn=<?= urlencode($row['nidn']) ?>" style="font-weight:700;color:var(--navy);">
                  <?= e($row['nama_dosen']) ?>
                </a>
                <div style="font-size:11.5px;color:var(--text-secondary);"><?= e($row['email']) ?></div>
              </td>
              <td><?= e($row['jenjang_prodi'] . ' ' . $row['nama_prodi']) ?></td>
              <td>
                <span class="badge <?= str_contains($row['jabatan_fungsional_terakhir'], 'Guru Besar') ? 'badge-gold' : 'badge-primary' ?>">
                  <?= e($row['jabatan_fungsional_terakhir']) ?>
                </span>
              </td>
              <td><span class="badge badge-neutral"><?= e($row['pendidikan_terakhir']) ?></span></td>
              <td><?= statusBadge($row['status_kepegawaian']) ?></td>
              <td>
                <div class="td-actions" style="justify-content:flex-end;">
                  <a href="index.php?page=dosen_detail&nidn=<?= urlencode($row['nidn']) ?>" class="btn btn-outline btn-sm" title="Detail 8 Tab">
                    <i data-lucide="eye"></i> Detail
                  </a>
                  <?php if (canEditDosen($row['nidn'])): ?>
                    <button type="button" class="btn btn-outline btn-sm"
                            onclick='openEditDosen(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                      <i data-lucide="pencil"></i> Edit
                    </button>
                  <?php endif; ?>
                  <?php if (isAdmin()): ?>
                    <form id="delDosen_<?= e($row['nidn']) ?>" method="post" action="index.php?page=dosen" style="display:inline;">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="nidn" value="<?= e($row['nidn']) ?>">
                      <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delDosen_<?= e($row['nidn']) ?>', '<?= e($row['nama_dosen']) ?>')">
                        <i data-lucide="trash-2"></i>
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?= renderPagination($pg, ['page' => 'dosen', 'q' => $q, 'prodi' => $fProdi ?: '', 'jabfung' => $fJab, 'status' => $fStatus]) ?>
</div>

<?php if (isAdmin()): ?>
<!-- Modal Tambah Dosen -->
<div class="modal-backdrop" id="modalTambahDosen">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3>Tambah Data Dosen</h3>
      <button type="button" class="modal-close" onclick="closeModal('modalTambahDosen')">&times;</button>
    </div>
    <form method="post" action="index.php?page=dosen" data-loading>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group">
            <label>NIDN <span class="req">*</span></label>
            <input type="text" name="nidn" class="form-control" required maxlength="20" placeholder="Contoh: 0015087901">
          </div>
          <div class="form-group">
            <label>Program Studi <span class="req">*</span></label>
            <select name="id_prodi" class="form-select" required>
              <?php foreach ($prodiList as $pr): ?>
                <option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Nama Lengkap dan Gelar <span class="req">*</span></label>
          <input type="text" name="nama_dosen" class="form-control" required placeholder="Contoh: Dr. Nama Dosen, M.Kom.">
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>Email UPI <span class="req">*</span></label>
            <input type="email" name="email" class="form-control" required placeholder="nama@upi.edu">
          </div>
          <div class="form-group">
            <label>Status Kepegawaian <span class="req">*</span></label>
            <select name="status_kepegawaian" class="form-select" required>
              <option value="Dosen Tetap PNS">Dosen Tetap PNS</option>
              <option value="Dosen Tetap Non-PNS">Dosen Tetap Non-PNS</option>
              <option value="PPPK">PPPK</option>
              <option value="Dosen Tidak Tetap">Dosen Tidak Tetap</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('modalTambahDosen')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Data Dosen</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Modal Edit Dosen -->
<div class="modal-backdrop" id="modalEditDosen">
  <div class="modal-dialog">
    <div class="modal-header">
      <h3>Edit Profil Dosen</h3>
      <button type="button" class="modal-close" onclick="closeModal('modalEditDosen')">&times;</button>
    </div>
    <form method="post" action="index.php?page=dosen" data-loading>
      <?= csrfField() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="nidn" id="editDosenNidn">
      <div class="modal-body">
        <div class="form-grid">
          <div class="form-group">
            <label>NIDN</label>
            <input type="text" id="editDosenNidnView" class="form-control" disabled>
          </div>
          <div class="form-group">
            <label>Program Studi <span class="req">*</span></label>
            <select name="id_prodi" id="editDosenProdi" class="form-select" required>
              <?php foreach ($prodiList as $pr): ?>
                <option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label>Nama Lengkap dan Gelar <span class="req">*</span></label>
          <input type="text" name="nama_dosen" id="editDosenNama" class="form-control" required>
        </div>
        <div class="form-grid">
          <div class="form-group">
            <label>Email UPI <span class="req">*</span></label>
            <input type="email" name="email" id="editDosenEmail" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Status Kepegawaian <span class="req">*</span></label>
            <select name="status_kepegawaian" id="editDosenStatus" class="form-select" required>
              <option value="Dosen Tetap PNS">Dosen Tetap PNS</option>
              <option value="Dosen Tetap Non-PNS">Dosen Tetap Non-PNS</option>
              <option value="PPPK">PPPK</option>
              <option value="Dosen Tidak Tetap">Dosen Tidak Tetap</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" onclick="closeModal('modalEditDosen')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditDosen(row) {
  document.getElementById('editDosenNidn').value = row.nidn;
  document.getElementById('editDosenNidnView').value = row.nidn;
  document.getElementById('editDosenNama').value = row.nama_dosen;
  document.getElementById('editDosenEmail').value = row.email;
  document.getElementById('editDosenProdi').value = row.id_prodi;
  document.getElementById('editDosenStatus').value = row.status_kepegawaian;
  openModal('modalEditDosen');
}
</script>

<?php renderFooter(); ?>
