<?php
$pdo = getDB();
$sub = $_GET['sub'] ?? 'pengampu';
$canEditAkademik = isAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEditAkademik && !isDosen()) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data pendidikan dan pengajaran.');
        header('Location: index.php?page=pendidikan&sub=' . urlencode($sub));
        exit;
    }

    $action = $_POST['action'] ?? '';
    $redirectSub = $_POST['redirect_sub'] ?? $sub;

    try {
        switch ($action) {
            case 'add_mk':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menambah mata kuliah.');
                $stmt = $pdo->prepare("INSERT INTO mata_kuliah (kode_mk, nama_mk, sks, id_prodi) VALUES (?, ?, ?, ?)");
                $stmt->execute([trim($_POST['kode_mk']), trim($_POST['nama_mk']), (int)$_POST['sks'], (int)$_POST['id_prodi']]);
                setFlash('success', 'Mata kuliah berhasil ditambahkan.');
                break;

            case 'del_mk':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menghapus mata kuliah.');
                $stmt = $pdo->prepare("DELETE FROM mata_kuliah WHERE kode_mk = ?");
                $stmt->execute([trim($_POST['kode_mk'])]);
                setFlash('success', 'Mata kuliah berhasil dihapus.');
                break;

            case 'add_kelas':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat membuka kelas.');
                $stmt = $pdo->prepare("INSERT INTO kelas (nama_kelas, jumlah_mahasiswa, kode_mk, id_ta) VALUES (?, ?, ?, ?)");
                $stmt->execute([trim($_POST['nama_kelas']), (int)$_POST['jumlah_mahasiswa'], trim($_POST['kode_mk']), (int)$_POST['id_ta']]);
                setFlash('success', 'Kelas baru berhasil dibuka.');
                break;

            case 'del_kelas':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menghapus kelas.');
                $stmt = $pdo->prepare("DELETE FROM kelas WHERE id_kelas = ?");
                $stmt->execute([(int)$_POST['id_kelas']]);
                setFlash('success', 'Kelas berhasil dihapus.');
                break;

            case 'add_pengampu':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menetapkan dosen pengampu.');
                $stmt = $pdo->prepare("INSERT INTO pengampu_kelas (nidn, id_kelas, peran_pengampu, sks_ekuivalen) VALUES (?, ?, ?, ?)");
                $stmt->execute([trim($_POST['nidn']), (int)$_POST['id_kelas'], $_POST['peran_pengampu'], (float)$_POST['sks_ekuivalen']]);
                setFlash('success', 'Dosen pengampu kelas berhasil ditetapkan.');
                break;

            case 'del_pengampu':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menghapus pengampu kelas.');
                $stmt = $pdo->prepare("DELETE FROM pengampu_kelas WHERE nidn = ? AND id_kelas = ?");
                $stmt->execute([trim($_POST['nidn']), (int)$_POST['id_kelas']]);
                setFlash('success', 'Pengampu kelas berhasil dihapus.');
                break;

            case 'add_mhs':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menambah mahasiswa.');
                $stmt = $pdo->prepare("INSERT INTO mahasiswa (nim, nama_mahasiswa, angkatan, id_prodi) VALUES (?, ?, ?, ?)");
                $stmt->execute([trim($_POST['nim']), trim($_POST['nama_mahasiswa']), (int)$_POST['angkatan'], (int)$_POST['id_prodi']]);
                setFlash('success', 'Data mahasiswa berhasil ditambahkan.');
                break;

            case 'del_mhs':
                if (!isAdmin()) throw new Exception('Hanya Admin Prodi yang dapat menghapus mahasiswa.');
                $stmt = $pdo->prepare("DELETE FROM mahasiswa WHERE nim = ?");
                $stmt->execute([trim($_POST['nim'])]);
                setFlash('success', 'Data mahasiswa berhasil dihapus.');
                break;

            case 'add_ta_mhs':
                $stmt = $pdo->prepare("INSERT INTO tugas_akhir (judul_tugas_akhir, jenis, status, nim) VALUES (?, ?, ?, ?)");
                $stmt->execute([trim($_POST['judul_tugas_akhir']), $_POST['jenis'], $_POST['status'], trim($_POST['nim'])]);
                setFlash('success', 'Data tugas akhir berhasil dicatat.');
                break;

            case 'update_ta_status':
                $stmt = $pdo->prepare("UPDATE tugas_akhir SET status = ? WHERE id_tugas_akhir = ?");
                $stmt->execute([$_POST['status'], (int)$_POST['id_tugas_akhir']]);
                setFlash('success', 'Status tugas akhir berhasil diperbarui.');
                break;

            case 'del_ta_mhs':
                $stmt = $pdo->prepare("DELETE FROM tugas_akhir WHERE id_tugas_akhir = ?");
                $stmt->execute([(int)$_POST['id_tugas_akhir']]);
                setFlash('success', 'Data tugas akhir berhasil dihapus.');
                break;

            case 'add_pembimbing':
                $stmt = $pdo->prepare("INSERT INTO pembimbing_tugas_akhir (nidn, id_tugas_akhir, peran_pembimbing) VALUES (?, ?, ?)");
                $stmt->execute([trim($_POST['nidn']), (int)$_POST['id_tugas_akhir'], $_POST['peran_pembimbing']]);
                setFlash('success', 'Dosen pembimbing tugas akhir berhasil ditambahkan.');
                break;

            case 'del_pembimbing':
                $stmt = $pdo->prepare("DELETE FROM pembimbing_tugas_akhir WHERE nidn = ? AND id_tugas_akhir = ?");
                $stmt->execute([trim($_POST['nidn']), (int)$_POST['id_tugas_akhir']]);
                setFlash('success', 'Pembimbing tugas akhir berhasil dihapus.');
                break;
        }
    } catch (Exception $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }

    header('Location: index.php?page=pendidikan&sub=' . urlencode($redirectSub));
    exit;
}

// Reference data for filters & modals
$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();
$taList    = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id_ta DESC")->fetchAll();
$dosenList = $pdo->query("SELECT nidn, nama_dosen FROM dosen ORDER BY nama_dosen")->fetchAll();
$mkList    = $pdo->query("SELECT * FROM mata_kuliah ORDER BY kode_mk")->fetchAll();
$mhsList   = $pdo->query("SELECT * FROM mahasiswa ORDER BY nim DESC")->fetchAll();
$kelasAll  = $pdo->query("SELECT k.id_kelas, k.nama_kelas, mk.kode_mk, mk.nama_mk, ta.tahun_ajaran, ta.semester FROM kelas k JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk JOIN tahun_akademik ta ON ta.id_ta = k.id_ta ORDER BY ta.id_ta DESC, mk.nama_mk")->fetchAll();
$taMhsAll  = $pdo->query("SELECT ta.id_tugas_akhir, ta.judul_tugas_akhir, m.nama_mahasiswa FROM tugas_akhir ta JOIN mahasiswa m ON m.nim = ta.nim ORDER BY ta.id_tugas_akhir DESC")->fetchAll();

// Filters
$fTa    = (int)($_GET['ta'] ?? 0);
$fSem   = trim($_GET['semester'] ?? '');
$fProdi = (int)($_GET['prodi'] ?? 0);
$fDosen = trim($_GET['nidn'] ?? '');
$q      = trim($_GET['q'] ?? '');
$hal    = (int)($_GET['hal'] ?? 1);

$submenus = [
    'mk'         => ['label' => 'Mata Kuliah', 'icon' => 'book'],
    'kelas'      => ['label' => 'Kelas', 'icon' => 'layers'],
    'pengampu'   => ['label' => 'Pengampu Kelas', 'icon' => 'user-check'],
    'mahasiswa'  => ['label' => 'Mahasiswa', 'icon' => 'users'],
    'ta'         => ['label' => 'Tugas Akhir', 'icon' => 'file-spreadsheet'],
    'pembimbing' => ['label' => 'Pembimbing Tugas Akhir', 'icon' => 'graduation-cap'],
];

renderHeader('Pendidikan dan Pengajaran', [['label' => 'Data Akademik'], ['label' => 'Pendidikan & Pengajaran']], 'pendidikan');
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Pendidikan dan Pengajaran</h1>
    <p class="page-subtitle">Pengelolaan mata kuliah, pembukaan kelas, penugasan dosen pengampu, mahasiswa, tugas akhir, dan dosen pembimbing.</p>
  </div>
</div>

<div class="tabs-nav">
  <?php foreach ($submenus as $k => $m): ?>
    <a href="index.php?page=pendidikan&sub=<?= $k ?>" class="tab-link <?= $sub === $k ? 'active' : '' ?>">
      <i data-lucide="<?= $m['icon'] ?>" style="width:15px;height:15px;"></i>
      <?= e($m['label']) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<form method="get" action="index.php" class="filter-bar">
  <input type="hidden" name="page" value="pendidikan">
  <input type="hidden" name="sub" value="<?= e($sub) ?>">
  <input type="text" name="q" class="form-control" style="flex:1;min-width:180px;" placeholder="Cari nama, kode, atau judul..." value="<?= e($q) ?>">
  <select name="ta" class="form-select">
    <option value="">Semua Tahun Akademik</option>
    <?php foreach ($taList as $t): ?>
      <option value="<?= $t['id_ta'] ?>" <?= $fTa === (int)$t['id_ta'] ? 'selected' : '' ?>>
        <?= e($t['tahun_ajaran'] . ' (' . $t['semester'] . ')') ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="semester" class="form-select">
    <option value="">Semua Semester</option>
    <?php foreach (['Ganjil', 'Genap', 'Pendek'] as $sm): ?>
      <option value="<?= e($sm) ?>" <?= $fSem === $sm ? 'selected' : '' ?>><?= e($sm) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="prodi" class="form-select">
    <option value="">Semua Program Studi</option>
    <?php foreach ($prodiList as $pr): ?>
      <option value="<?= $pr['id_prodi'] ?>" <?= $fProdi === (int)$pr['id_prodi'] ? 'selected' : '' ?>>
        <?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <select name="nidn" class="form-select">
    <option value="">Semua Dosen</option>
    <?php foreach ($dosenList as $d): ?>
      <option value="<?= e($d['nidn']) ?>" <?= $fDosen === $d['nidn'] ? 'selected' : '' ?>><?= e($d['nama_dosen']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-navy"><i data-lucide="filter"></i> Terapkan</button>
  <a href="index.php?page=pendidikan&sub=<?= e($sub) ?>" class="btn btn-outline">Reset</a>
</form>

<?php if ($sub === 'mk'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(mk.kode_mk LIKE ? OR mk.nama_mk LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fProdi > 0) { $w[] = "mk.id_prodi = ?"; $p[] = $fProdi; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo, "SELECT COUNT(*) FROM mata_kuliah mk WHERE $ws", "SELECT mk.*, ps.nama_prodi, ps.jenjang FROM mata_kuliah mk JOIN program_studi ps ON ps.id_prodi = mk.id_prodi WHERE $ws ORDER BY mk.kode_mk", $p, $hal, 10);
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Daftar Mata Kuliah</h3>
      <?php if (isAdmin()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddMk')"><i data-lucide="plus"></i> Tambah Mata Kuliah</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Kode MK</th><th>Nama Mata Kuliah</th><th>SKS</th><th>Program Studi</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><code><?= e($r['kode_mk']) ?></code></td>
              <td><strong><?= e($r['nama_mk']) ?></strong></td>
              <td><?= (int)$r['sks'] ?> SKS</td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <?php if (isAdmin()): ?>
                <td>
                  <form id="delMk_<?= e($r['kode_mk']) ?>" method="post" action="index.php?page=pendidikan&sub=mk">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_mk"><input type="hidden" name="redirect_sub" value="mk"><input type="hidden" name="kode_mk" value="<?= e($r['kode_mk']) ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delMk_<?= e($r['kode_mk']) ?>', '<?= e($r['nama_mk']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'mk', 'q' => $q, 'prodi' => $fProdi ?: '']) ?>
  </div>

<?php elseif ($sub === 'kelas'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(k.nama_kelas LIKE ? OR mk.nama_mk LIKE ? OR mk.kode_mk LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fTa > 0) { $w[] = "k.id_ta = ?"; $p[] = $fTa; }
    if ($fSem !== '') { $w[] = "ta.semester = ?"; $p[] = $fSem; }
    if ($fProdi > 0) { $w[] = "mk.id_prodi = ?"; $p[] = $fProdi; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo,
        "SELECT COUNT(*) FROM kelas k JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk JOIN tahun_akademik ta ON ta.id_ta = k.id_ta WHERE $ws",
        "SELECT k.*, mk.nama_mk, mk.sks, ta.tahun_ajaran, ta.semester, ps.nama_prodi, ps.jenjang
         FROM kelas k
         JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk
         JOIN program_studi ps ON ps.id_prodi = mk.id_prodi
         JOIN tahun_akademik ta ON ta.id_ta = k.id_ta
         WHERE $ws ORDER BY ta.id_ta DESC, mk.kode_mk",
        $p, $hal, 10
    );
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Daftar Kelas Perkuliahan</h3>
      <?php if (isAdmin()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddKelas')"><i data-lucide="plus"></i> Buka Kelas Baru</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Tahun Akademik</th><th>Kode MK</th><th>Mata Kuliah</th><th>Kelas</th><th>Jml Mhs</th><th>Prodi</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><?= e($r['tahun_ajaran'] . ' ' . $r['semester']) ?></td>
              <td><code><?= e($r['kode_mk']) ?></code></td>
              <td><strong><?= e($r['nama_mk']) ?></strong> (<?= (int)$r['sks'] ?> SKS)</td>
              <td><span class="badge badge-primary"><?= e($r['nama_kelas']) ?></span></td>
              <td><?= (int)$r['jumlah_mahasiswa'] ?> mhs</td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <?php if (isAdmin()): ?>
                <td>
                  <form id="delKelas_<?= $r['id_kelas'] ?>" method="post" action="index.php?page=pendidikan&sub=kelas">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_kelas"><input type="hidden" name="redirect_sub" value="kelas"><input type="hidden" name="id_kelas" value="<?= $r['id_kelas'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delKelas_<?= $r['id_kelas'] ?>', '<?= e($r['nama_mk'] . ' - ' . $r['nama_kelas']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'kelas', 'q' => $q, 'ta' => $fTa ?: '', 'semester' => $fSem, 'prodi' => $fProdi ?: '']) ?>
  </div>

<?php elseif ($sub === 'pengampu'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(d.nama_dosen LIKE ? OR mk.nama_mk LIKE ? OR k.nama_kelas LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fTa > 0) { $w[] = "k.id_ta = ?"; $p[] = $fTa; }
    if ($fSem !== '') { $w[] = "ta.semester = ?"; $p[] = $fSem; }
    if ($fProdi > 0) { $w[] = "mk.id_prodi = ?"; $p[] = $fProdi; }
    if ($fDosen !== '') { $w[] = "pk.nidn = ?"; $p[] = $fDosen; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo,
        "SELECT COUNT(*) FROM pengampu_kelas pk JOIN dosen d ON d.nidn = pk.nidn JOIN kelas k ON k.id_kelas = pk.id_kelas JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk JOIN tahun_akademik ta ON ta.id_ta = k.id_ta WHERE $ws",
        "SELECT pk.*, d.nama_dosen, k.nama_kelas, mk.kode_mk, mk.nama_mk, ta.tahun_ajaran, ta.semester
         FROM pengampu_kelas pk
         JOIN dosen d ON d.nidn = pk.nidn
         JOIN kelas k ON k.id_kelas = pk.id_kelas
         JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk
         JOIN tahun_akademik ta ON ta.id_ta = k.id_ta
         WHERE $ws ORDER BY ta.id_ta DESC, d.nama_dosen",
        $p, $hal, 10
    );
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Riwayat Pengajaran &amp; Pengampu Kelas</h3>
      <?php if (isAdmin()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddPengampu')"><i data-lucide="plus"></i> Tetapkan Pengampu</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Tahun Akademik</th><th>Dosen Pengampu</th><th>Mata Kuliah</th><th>Kelas</th><th>Peran</th><th>SKS Ekuivalen</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><?= e($r['tahun_ajaran'] . ' ' . $r['semester']) ?></td>
              <td><a href="index.php?page=dosen_detail&nidn=<?= urlencode($r['nidn']) ?>&tab=tridharma"><strong><?= e($r['nama_dosen']) ?></strong></a></td>
              <td><code><?= e($r['kode_mk']) ?></code> <?= e($r['nama_mk']) ?></td>
              <td><?= e($r['nama_kelas']) ?></td>
              <td><span class="badge badge-info"><?= e($r['peran_pengampu']) ?></span></td>
              <td><strong><?= number_format((float)$r['sks_ekuivalen'], 2) ?></strong> SKS</td>
              <?php if (isAdmin()): ?>
                <td>
                  <form id="delPgp_<?= e($r['nidn']) ?>_<?= $r['id_kelas'] ?>" method="post" action="index.php?page=pendidikan&sub=pengampu">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_pengampu"><input type="hidden" name="redirect_sub" value="pengampu"><input type="hidden" name="nidn" value="<?= e($r['nidn']) ?>"><input type="hidden" name="id_kelas" value="<?= $r['id_kelas'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPgp_<?= e($r['nidn']) ?>_<?= $r['id_kelas'] ?>', '<?= e($r['nama_dosen'] . ' - ' . $r['nama_mk']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'pengampu', 'q' => $q, 'ta' => $fTa ?: '', 'semester' => $fSem, 'prodi' => $fProdi ?: '', 'nidn' => $fDosen]) ?>
  </div>

<?php elseif ($sub === 'mahasiswa'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(m.nim LIKE ? OR m.nama_mahasiswa LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fProdi > 0) { $w[] = "m.id_prodi = ?"; $p[] = $fProdi; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo, "SELECT COUNT(*) FROM mahasiswa m WHERE $ws", "SELECT m.*, ps.nama_prodi, ps.jenjang FROM mahasiswa m JOIN program_studi ps ON ps.id_prodi = m.id_prodi WHERE $ws ORDER BY m.angkatan DESC, m.nim", $p, $hal, 10);
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Data Mahasiswa</h3>
      <?php if (isAdmin()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddMhs')"><i data-lucide="plus"></i> Tambah Mahasiswa</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>NIM</th><th>Nama Mahasiswa</th><th>Angkatan</th><th>Program Studi</th><?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><code><?= e($r['nim']) ?></code></td>
              <td><strong><?= e($r['nama_mahasiswa']) ?></strong></td>
              <td><?= e($r['angkatan']) ?></td>
              <td><?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></td>
              <?php if (isAdmin()): ?>
                <td>
                  <form id="delMhs_<?= e($r['nim']) ?>" method="post" action="index.php?page=pendidikan&sub=mahasiswa">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_mhs"><input type="hidden" name="redirect_sub" value="mahasiswa"><input type="hidden" name="nim" value="<?= e($r['nim']) ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delMhs_<?= e($r['nim']) ?>', '<?= e($r['nama_mahasiswa']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'mahasiswa', 'q' => $q, 'prodi' => $fProdi ?: '']) ?>
  </div>

<?php elseif ($sub === 'ta'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(ta.judul_tugas_akhir LIKE ? OR m.nama_mahasiswa LIKE ? OR m.nim LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fProdi > 0) { $w[] = "m.id_prodi = ?"; $p[] = $fProdi; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo,
        "SELECT COUNT(*) FROM tugas_akhir ta JOIN mahasiswa m ON m.nim = ta.nim WHERE $ws",
        "SELECT ta.*, m.nama_mahasiswa, ps.nama_prodi, ps.jenjang,
                GROUP_CONCAT(CONCAT(d.nama_dosen, ' (', pta.peran_pembimbing, ')') ORDER BY pta.peran_pembimbing SEPARATOR '; ') AS pembimbing
         FROM tugas_akhir ta
         JOIN mahasiswa m ON m.nim = ta.nim
         JOIN program_studi ps ON ps.id_prodi = m.id_prodi
         LEFT JOIN pembimbing_tugas_akhir pta ON pta.id_tugas_akhir = ta.id_tugas_akhir
         LEFT JOIN dosen d ON d.nidn = pta.nidn
         WHERE $ws
         GROUP BY ta.id_tugas_akhir
         ORDER BY ta.id_tugas_akhir DESC",
        $p, $hal, 10
    );
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Data Tugas Akhir Mahasiswa</h3>
      <?php if (canManageTriDharma()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddTa')"><i data-lucide="plus"></i> Catat Tugas Akhir</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Mahasiswa</th><th>Judul Tugas Akhir</th><th>Jenis</th><th>Pembimbing</th><th>Status</th><?php if (canManageTriDharma()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><strong><?= e($r['nama_mahasiswa']) ?></strong><div style="font-size:11.5px;color:var(--text-secondary);"><code><?= e($r['nim']) ?></code> &bull; <?= e($r['jenjang'] . ' ' . $r['nama_prodi']) ?></div></td>
              <td><?= e($r['judul_tugas_akhir']) ?></td>
              <td><span class="badge badge-neutral"><?= e($r['jenis']) ?></span></td>
              <td style="font-size:12px;color:var(--text-secondary);"><?= e($r['pembimbing'] ?: '-') ?></td>
              <td><?= statusBadge($r['status']) ?></td>
              <?php if (canManageTriDharma()): ?>
                <td>
                  <div class="td-actions">
                    <form method="post" action="index.php?page=pendidikan&sub=ta" style="display:inline-flex;gap:4px;">
                      <?= csrfField() ?><input type="hidden" name="action" value="update_ta_status"><input type="hidden" name="redirect_sub" value="ta"><input type="hidden" name="id_tugas_akhir" value="<?= $r['id_tugas_akhir'] ?>">
                      <select name="status" class="form-select" style="padding:4px 6px;font-size:11.5px;" onchange="this.form.submit()">
                        <?php foreach (['Pengajuan','Bimbingan','Seminar','Sidang','Selesai'] as $st): ?>
                          <option value="<?= e($st) ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                    <form id="delTa_<?= $r['id_tugas_akhir'] ?>" method="post" action="index.php?page=pendidikan&sub=ta">
                      <?= csrfField() ?><input type="hidden" name="action" value="del_ta_mhs"><input type="hidden" name="redirect_sub" value="ta"><input type="hidden" name="id_tugas_akhir" value="<?= $r['id_tugas_akhir'] ?>">
                      <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delTa_<?= $r['id_tugas_akhir'] ?>', '<?= e($r['judul_tugas_akhir']) ?>')"><i data-lucide="trash-2"></i></button>
                    </form>
                  </div>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'ta', 'q' => $q, 'prodi' => $fProdi ?: '']) ?>
  </div>

<?php elseif ($sub === 'pembimbing'):
    $w = ['1=1']; $p = [];
    if ($q !== '') { $w[] = "(d.nama_dosen LIKE ? OR ta.judul_tugas_akhir LIKE ? OR m.nama_mahasiswa LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; $p[] = "%$q%"; }
    if ($fProdi > 0) { $w[] = "m.id_prodi = ?"; $p[] = $fProdi; }
    if ($fDosen !== '') { $w[] = "pta.nidn = ?"; $p[] = $fDosen; }
    $ws = implode(' AND ', $w);
    $pg = paginateQuery($pdo,
        "SELECT COUNT(*) FROM pembimbing_tugas_akhir pta JOIN dosen d ON d.nidn = pta.nidn JOIN tugas_akhir ta ON ta.id_tugas_akhir = pta.id_tugas_akhir JOIN mahasiswa m ON m.nim = ta.nim WHERE $ws",
        "SELECT pta.*, d.nama_dosen, ta.judul_tugas_akhir, ta.jenis, ta.status, m.nim, m.nama_mahasiswa
         FROM pembimbing_tugas_akhir pta
         JOIN dosen d ON d.nidn = pta.nidn
         JOIN tugas_akhir ta ON ta.id_tugas_akhir = pta.id_tugas_akhir
         JOIN mahasiswa m ON m.nim = ta.nim
         WHERE $ws ORDER BY pta.id_tugas_akhir DESC, pta.peran_pembimbing",
        $p, $hal, 10
    );
?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Penugasan Dosen Pembimbing Tugas Akhir</h3>
      <?php if (canManageTriDharma()): ?><button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddPembimbing')"><i data-lucide="plus"></i> Tetapkan Pembimbing</button><?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Dosen Pembimbing</th><th>Peran</th><th>Mahasiswa</th><th>Judul Tugas Akhir</th><th>Status</th><?php if (canManageTriDharma()): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pg['rows'] as $i => $r): ?>
            <tr>
              <td><?= $pg['startRow'] + $i ?></td>
              <td><strong><?= e($r['nama_dosen']) ?></strong></td>
              <td><span class="badge badge-primary"><?= e($r['peran_pembimbing']) ?></span></td>
              <td><?= e($r['nama_mahasiswa']) ?> (<code><?= e($r['nim']) ?></code>)</td>
              <td><?= e($r['judul_tugas_akhir']) ?></td>
              <td><?= statusBadge($r['status']) ?></td>
              <?php if (canManageTriDharma()): ?>
                <td>
                  <form id="delPmb_<?= e($r['nidn']) ?>_<?= $r['id_tugas_akhir'] ?>" method="post" action="index.php?page=pendidikan&sub=pembimbing">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_pembimbing"><input type="hidden" name="redirect_sub" value="pembimbing"><input type="hidden" name="nidn" value="<?= e($r['nidn']) ?>"><input type="hidden" name="id_tugas_akhir" value="<?= $r['id_tugas_akhir'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPmb_<?= e($r['nidn']) ?>_<?= $r['id_tugas_akhir'] ?>', '<?= e($r['nama_dosen']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderPagination($pg, ['page' => 'pendidikan', 'sub' => 'pembimbing', 'q' => $q, 'prodi' => $fProdi ?: '', 'nidn' => $fDosen]) ?>
  </div>
<?php endif; ?>

<!-- Modals -->
<div class="modal-backdrop" id="modalAddMk"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Mata Kuliah</h3><button type="button" class="modal-close" onclick="closeModal('modalAddMk')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=mk" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_mk"><input type="hidden" name="redirect_sub" value="mk">
<div class="modal-body">
  <div class="form-grid"><div class="form-group"><label>Kode MK</label><input type="text" name="kode_mk" class="form-control" required></div><div class="form-group"><label>SKS</label><input type="number" name="sks" class="form-control" min="1" max="6" value="3" required></div></div>
  <div class="form-group"><label>Nama Mata Kuliah</label><input type="text" name="nama_mk" class="form-control" required></div>
  <div class="form-group"><label>Program Studi</label><select name="id_prodi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddMk')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddKelas"><div class="modal-dialog"><div class="modal-header"><h3>Buka Kelas Perkuliahan</h3><button type="button" class="modal-close" onclick="closeModal('modalAddKelas')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=kelas" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_kelas"><input type="hidden" name="redirect_sub" value="kelas">
<div class="modal-body">
  <div class="form-group"><label>Mata Kuliah</label><select name="kode_mk" class="form-select"><?php foreach ($mkList as $m): ?><option value="<?= e($m['kode_mk']) ?>"><?= e($m['kode_mk'] . ' - ' . $m['nama_mk']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Tahun Akademik</label><select name="id_ta" class="form-select"><?php foreach ($taList as $t): ?><option value="<?= $t['id_ta'] ?>"><?= e($t['tahun_ajaran'] . ' ' . $t['semester']) ?></option><?php endforeach; ?></select></div>
  <div class="form-grid"><div class="form-group"><label>Nama Kelas</label><input type="text" name="nama_kelas" class="form-control" placeholder="Contoh: Ilkom-C" required></div><div class="form-group"><label>Jumlah Mahasiswa</label><input type="number" name="jumlah_mahasiswa" class="form-control" min="1" value="35" required></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddKelas')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddPengampu"><div class="modal-dialog"><div class="modal-header"><h3>Tetapkan Pengampu Kelas</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPengampu')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=pengampu" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_pengampu"><input type="hidden" name="redirect_sub" value="pengampu">
<div class="modal-body">
  <div class="form-group"><label>Dosen</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Kelas</label><select name="id_kelas" class="form-select"><?php foreach ($kelasAll as $k): ?><option value="<?= $k['id_kelas'] ?>"><?= e($k['tahun_ajaran'] . ' ' . $k['semester'] . ' | ' . $k['nama_mk'] . ' (' . $k['nama_kelas'] . ')') ?></option><?php endforeach; ?></select></div>
  <div class="form-grid"><div class="form-group"><label>Peran Pengampu</label><select name="peran_pengampu" class="form-select"><option>Koordinator</option><option>Pengampu Utama</option><option>Anggota Tim Teaching</option></select></div><div class="form-group"><label>SKS Ekuivalen</label><input type="number" step="0.25" name="sks_ekuivalen" class="form-control" value="3.00" required></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPengampu')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddMhs"><div class="modal-dialog"><div class="modal-header"><h3>Tambah Mahasiswa</h3><button type="button" class="modal-close" onclick="closeModal('modalAddMhs')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=mahasiswa" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_mhs"><input type="hidden" name="redirect_sub" value="mahasiswa">
<div class="modal-body">
  <div class="form-grid"><div class="form-group"><label>NIM</label><input type="text" name="nim" class="form-control" required></div><div class="form-group"><label>Angkatan</label><input type="number" name="angkatan" class="form-control" value="2025" required></div></div>
  <div class="form-group"><label>Nama Mahasiswa</label><input type="text" name="nama_mahasiswa" class="form-control" required></div>
  <div class="form-group"><label>Program Studi</label><select name="id_prodi" class="form-select"><?php foreach ($prodiList as $pr): ?><option value="<?= $pr['id_prodi'] ?>"><?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?></option><?php endforeach; ?></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddMhs')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddTa"><div class="modal-dialog"><div class="modal-header"><h3>Catat Tugas Akhir</h3><button type="button" class="modal-close" onclick="closeModal('modalAddTa')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=ta" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_ta_mhs"><input type="hidden" name="redirect_sub" value="ta">
<div class="modal-body">
  <div class="form-group"><label>Mahasiswa</label><select name="nim" class="form-select"><?php foreach ($mhsList as $m): ?><option value="<?= e($m['nim']) ?>"><?= e($m['nim'] . ' - ' . $m['nama_mahasiswa']) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Judul Tugas Akhir</label><textarea name="judul_tugas_akhir" class="form-control" rows="2" required></textarea></div>
  <div class="form-grid"><div class="form-group"><label>Jenis</label><select name="jenis" class="form-select"><option>Skripsi</option><option>Tesis</option><option>Disertasi</option><option>Tugas Akhir</option></select></div><div class="form-group"><label>Status</label><select name="status" class="form-select"><option>Pengajuan</option><option>Bimbingan</option><option>Seminar</option><option>Sidang</option><option>Selesai</option></select></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddTa')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<div class="modal-backdrop" id="modalAddPembimbing"><div class="modal-dialog"><div class="modal-header"><h3>Tetapkan Pembimbing Tugas Akhir</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPembimbing')">&times;</button></div>
<form method="post" action="index.php?page=pendidikan&sub=pembimbing" data-loading><?= csrfField() ?><input type="hidden" name="action" value="add_pembimbing"><input type="hidden" name="redirect_sub" value="pembimbing">
<div class="modal-body">
  <div class="form-group"><label>Tugas Akhir</label><select name="id_tugas_akhir" class="form-select"><?php foreach ($taMhsAll as $tm): ?><option value="<?= $tm['id_tugas_akhir'] ?>"><?= e($tm['nama_mahasiswa'] . ' - ' . mb_strimwidth($tm['judul_tugas_akhir'], 0, 55, '...')) ?></option><?php endforeach; ?></select></div>
  <div class="form-grid"><div class="form-group"><label>Dosen Pembimbing</label><select name="nidn" class="form-select"><?php foreach ($dosenList as $d): ?><option value="<?= e($d['nidn']) ?>"><?= e($d['nama_dosen']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Peran</label><select name="peran_pembimbing" class="form-select"><option>Pembimbing 1</option><option>Pembimbing 2</option></select></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPembimbing')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div>

<?php renderFooter(); ?>
