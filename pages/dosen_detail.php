<?php
$pdo = getDB();
$nidn = trim($_GET['nidn'] ?? '');
$tab  = trim($_GET['tab'] ?? 'profil');

$stmtDosen = $pdo->prepare("SELECT * FROM v_profil_lengkap_dosen WHERE nidn = ?");
$stmtDosen->execute([$nidn]);
$dosen = $stmtDosen->fetch();

if (!$dosen) {
    setFlash('error', 'Data dosen tidak ditemukan.');
    header('Location: index.php?page=dosen');
    exit;
}

$canEdit = canEditDosen($nidn);

// Handle POST sub-entity CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    if (!$canEdit) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk mengubah data dosen ini.');
        header('Location: index.php?page=dosen_detail&nidn=' . urlencode($nidn) . '&tab=' . urlencode($tab));
        exit;
    }

    $action = $_POST['action'] ?? '';
    $redirectTab = $_POST['redirect_tab'] ?? $tab;

    try {
        switch ($action) {
            case 'update_profil':
                $stmt = $pdo->prepare("UPDATE dosen SET nama_dosen = ?, status_kepegawaian = ?, email = ?, id_prodi = ? WHERE nidn = ?");
                $stmt->execute([
                    trim($_POST['nama_dosen']),
                    trim($_POST['status_kepegawaian']),
                    trim($_POST['email']),
                    (int)$_POST['id_prodi'],
                    $nidn
                ]);
                setFlash('success', 'Profil utama dosen berhasil diperbarui.');
                break;

            case 'add_pendidikan':
                $stmt = $pdo->prepare("INSERT INTO riwayat_pendidikan (jenjang, bidang_studi, perguruan_tinggi, tahun_lulus, nidn) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$_POST['jenjang'], trim($_POST['bidang_studi']), trim($_POST['perguruan_tinggi']), (int)$_POST['tahun_lulus'], $nidn]);
                setFlash('success', 'Riwayat pendidikan berhasil ditambahkan.');
                break;

            case 'del_pendidikan':
                $stmt = $pdo->prepare("DELETE FROM riwayat_pendidikan WHERE id_pendidikan = ? AND nidn = ?");
                $stmt->execute([(int)$_POST['id_pendidikan'], $nidn]);
                setFlash('success', 'Riwayat pendidikan berhasil dihapus.');
                break;

            case 'add_jabfung':
                $stmt = $pdo->prepare("INSERT INTO riwayat_jabatan_fungsional (nidn, id_jabfung, tmt_jabatan, nomor_sk) VALUES (?, ?, ?, ?)");
                $stmt->execute([$nidn, (int)$_POST['id_jabfung'], $_POST['tmt_jabatan'], trim($_POST['nomor_sk'])]);
                setFlash('success', 'Riwayat jabatan fungsional berhasil ditambahkan.');
                break;

            case 'del_jabfung':
                $stmt = $pdo->prepare("DELETE FROM riwayat_jabatan_fungsional WHERE nidn = ? AND id_jabfung = ?");
                $stmt->execute([$nidn, (int)$_POST['id_jabfung']]);
                setFlash('success', 'Riwayat jabatan fungsional berhasil dihapus.');
                break;

            case 'add_keahlian':
                $stmt = $pdo->prepare("INSERT INTO keahlian_dosen (nidn, id_keahlian) VALUES (?, ?)");
                $stmt->execute([$nidn, (int)$_POST['id_keahlian']]);
                setFlash('success', 'Bidang keahlian dosen berhasil ditambahkan.');
                break;

            case 'del_keahlian':
                $stmt = $pdo->prepare("DELETE FROM keahlian_dosen WHERE nidn = ? AND id_keahlian = ?");
                $stmt->execute([$nidn, (int)$_POST['id_keahlian']]);
                setFlash('success', 'Bidang keahlian dosen berhasil dihapus.');
                break;

            case 'add_sertifikasi':
                $stmt = $pdo->prepare("INSERT INTO sertifikasi (nama_sertifikasi, lembaga_penerbit, nomor_sertifikat, tanggal_terbit, nidn) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([trim($_POST['nama_sertifikasi']), trim($_POST['lembaga_penerbit']), trim($_POST['nomor_sertifikat']), $_POST['tanggal_terbit'], $nidn]);
                setFlash('success', 'Sertifikasi berhasil ditambahkan.');
                break;

            case 'del_sertifikasi':
                $stmt = $pdo->prepare("DELETE FROM sertifikasi WHERE id_sertifikasi = ? AND nidn = ?");
                $stmt->execute([(int)$_POST['id_sertifikasi'], $nidn]);
                setFlash('success', 'Sertifikasi berhasil dihapus.');
                break;

            case 'add_pelatihan':
                $stmt = $pdo->prepare("INSERT INTO peserta_pelatihan (nidn, id_pelatihan, nomor_sertifikat) VALUES (?, ?, ?)");
                $stmt->execute([$nidn, (int)$_POST['id_pelatihan'], trim($_POST['nomor_sertifikat'])]);
                setFlash('success', 'Keikutsertaan pelatihan berhasil ditambahkan.');
                break;

            case 'del_pelatihan':
                $stmt = $pdo->prepare("DELETE FROM peserta_pelatihan WHERE nidn = ? AND id_pelatihan = ?");
                $stmt->execute([$nidn, (int)$_POST['id_pelatihan']]);
                setFlash('success', 'Data pelatihan berhasil dihapus.');
                break;

            case 'add_tugas':
                $tglSelesai = trim($_POST['tanggal_selesai'] ?? '');
                $stmt = $pdo->prepare("INSERT INTO tugas_tambahan (nama_jabatan, nomor_sk, tanggal_mulai, tanggal_selesai, nidn) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([trim($_POST['nama_jabatan']), trim($_POST['nomor_sk']), $_POST['tanggal_mulai'], $tglSelesai !== '' ? $tglSelesai : null, $nidn]);
                setFlash('success', 'Tugas tambahan / jabatan struktural berhasil ditambahkan.');
                break;

            case 'del_tugas':
                $stmt = $pdo->prepare("DELETE FROM tugas_tambahan WHERE id_tugas = ? AND nidn = ?");
                $stmt->execute([(int)$_POST['id_tugas'], $nidn]);
                setFlash('success', 'Tugas tambahan berhasil dihapus.');
                break;
        }
    } catch (PDOException $e) {
        setFlash('error', 'Operasi gagal: ' . $e->getMessage());
    }

    header('Location: index.php?page=dosen_detail&nidn=' . urlencode($nidn) . '&tab=' . urlencode($redirectTab));
    exit;
}

// Fetch sub-tables
$extIds = getDosenExternalIds($nidn);
$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY jenjang, nama_prodi")->fetchAll();
$allJabfung = $pdo->query("SELECT * FROM jabatan_fungsional ORDER BY angka_kredit_min")->fetchAll();
$allKeahlian = $pdo->query("SELECT * FROM bidang_keahlian ORDER BY nama_keahlian")->fetchAll();
$allPelatihan = $pdo->query("SELECT * FROM pelatihan ORDER BY tahun DESC")->fetchAll();

$riwayatPendidikan = $pdo->prepare("SELECT * FROM riwayat_pendidikan WHERE nidn = ? ORDER BY tahun_lulus DESC");
$riwayatPendidikan->execute([$nidn]);
$riwayatPendidikan = $riwayatPendidikan->fetchAll();

$riwayatJabfung = $pdo->prepare("
    SELECT rjf.*, jf.nama_jabfung, jf.angka_kredit_min
    FROM riwayat_jabatan_fungsional rjf
    JOIN jabatan_fungsional jf ON jf.id_jabfung = rjf.id_jabfung
    WHERE rjf.nidn = ?
    ORDER BY rjf.tmt_jabatan DESC
");
$riwayatJabfung->execute([$nidn]);
$riwayatJabfung = $riwayatJabfung->fetchAll();

$keahlianDosen = $pdo->prepare("
    SELECT kd.*, bk.nama_keahlian
    FROM keahlian_dosen kd
    JOIN bidang_keahlian bk ON bk.id_keahlian = kd.id_keahlian
    WHERE kd.nidn = ?
    ORDER BY bk.nama_keahlian
");
$keahlianDosen->execute([$nidn]);
$keahlianDosen = $keahlianDosen->fetchAll();

$sertifikasiList = $pdo->prepare("SELECT * FROM sertifikasi WHERE nidn = ? ORDER BY tanggal_terbit DESC");
$sertifikasiList->execute([$nidn]);
$sertifikasiList = $sertifikasiList->fetchAll();

$pelatihanDosen = $pdo->prepare("
    SELECT pp.*, p.nama_pelatihan, p.penyelenggara, p.tahun, p.durasi_jam
    FROM peserta_pelatihan pp
    JOIN pelatihan p ON p.id_pelatihan = pp.id_pelatihan
    WHERE pp.nidn = ?
    ORDER BY p.tahun DESC
");
$pelatihanDosen->execute([$nidn]);
$pelatihanDosen = $pelatihanDosen->fetchAll();

$tugasTambahan = $pdo->prepare("SELECT * FROM tugas_tambahan WHERE nidn = ? ORDER BY tanggal_mulai DESC");
$tugasTambahan->execute([$nidn]);
$tugasTambahan = $tugasTambahan->fetchAll();

// Kinerja Tri Dharma summary
$stmtKinerja = $pdo->prepare("SELECT * FROM v_rekap_kinerja_dosen WHERE nidn = ?");
$stmtKinerja->execute([$nidn]);
$kinerja = $stmtKinerja->fetch();

$pengajaranList = $pdo->prepare("
    SELECT k.nama_kelas, mk.kode_mk, mk.nama_mk, mk.sks, ta.tahun_ajaran, ta.semester, pk.peran_pengampu, pk.sks_ekuivalen
    FROM pengampu_kelas pk
    JOIN kelas k ON k.id_kelas = pk.id_kelas
    JOIN mata_kuliah mk ON mk.kode_mk = k.kode_mk
    JOIN tahun_akademik ta ON ta.id_ta = k.id_ta
    WHERE pk.nidn = ?
    ORDER BY ta.id_ta DESC, mk.nama_mk
");
$pengajaranList->execute([$nidn]);
$pengajaranList = $pengajaranList->fetchAll();

$penelitianList = $pdo->prepare("
    SELECT p.*, sd.nama_sumber, ap.peran
    FROM anggota_penelitian ap
    JOIN penelitian p ON p.id_penelitian = ap.id_penelitian
    JOIN sumber_dana sd ON sd.id_sumber_dana = p.id_sumber_dana
    WHERE ap.nidn = ?
    ORDER BY p.tahun_pelaksanaan DESC
");
$penelitianList->execute([$nidn]);
$penelitianList = $penelitianList->fetchAll();

$pkmList = $pdo->prepare("
    SELECT pm.*, sd.nama_sumber, ap.peran
    FROM anggota_pengabdian ap
    JOIN pengabdian_masyarakat pm ON pm.id_pkm = ap.id_pkm
    JOIN sumber_dana sd ON sd.id_sumber_dana = pm.id_sumber_dana
    WHERE ap.nidn = ?
    ORDER BY pm.tahun_pelaksanaan DESC
");
$pkmList->execute([$nidn]);
$pkmList = $pkmList->fetchAll();

$publikasiList = $pdo->prepare("
    SELECT pub.*, mp.nama_media, mp.peringkat_indeks, pp.urutan_penulis
    FROM penulis_publikasi pp
    JOIN publikasi pub ON pub.id_publikasi = pp.id_publikasi
    JOIN media_publikasi mp ON mp.id_media = pub.id_media
    WHERE pp.nidn = ?
    ORDER BY pub.tahun_terbit DESC
");
$publikasiList->execute([$nidn]);
$publikasiList = $publikasiList->fetchAll();

$hkiList = $pdo->prepare("
    SELECT h.*, ph.urutan_pencipta
    FROM pencipta_hki ph
    JOIN hki h ON h.id_hki = ph.id_hki
    WHERE ph.nidn = ?
    ORDER BY h.tahun DESC
");
$hkiList->execute([$nidn]);
$hkiList = $hkiList->fetchAll();

$tabs = [
    'profil'     => ['label' => 'Profil Utama', 'icon' => 'user'],
    'pendidikan' => ['label' => 'Riwayat Pendidikan', 'icon' => 'graduation-cap'],
    'jabfung'    => ['label' => 'Jabatan Fungsional', 'icon' => 'briefcase'],
    'keahlian'   => ['label' => 'Bidang Keahlian', 'icon' => 'sparkles'],
    'sertifikasi'=> ['label' => 'Sertifikasi', 'icon' => 'badge-check'],
    'pelatihan'  => ['label' => 'Pelatihan', 'icon' => 'presentation'],
    'tugas'      => ['label' => 'Tugas Tambahan', 'icon' => 'landmark'],
    'tridharma'  => ['label' => 'Kinerja Tri Dharma', 'icon' => 'bar-chart-3'],
];

renderHeader('Detail Dosen - ' . $dosen['nama_dosen'], [
    ['label' => 'Data Dosen', 'url' => 'index.php?page=dosen'],
    ['label' => $dosen['nama_dosen']]
], 'dosen');
?>

<div class="page-header">
  <div style="display:flex;align-items:center;gap:14px;">
    <div class="user-avatar" style="width:54px;height:54px;font-size:18px;border-radius:14px;">
      <?= e(getInitials($dosen['nama_dosen'])) ?>
    </div>
    <div>
      <h1 class="page-title"><?= e($dosen['nama_dosen']) ?></h1>
      <p class="page-subtitle">
        NIDN: <code><?= e($dosen['nidn']) ?></code> &bull;
        <?= e($dosen['jenjang_prodi'] . ' ' . $dosen['nama_prodi']) ?> &bull;
        <span class="badge badge-gold"><?= e($dosen['jabatan_fungsional_terakhir']) ?></span>
        <?= statusBadge($dosen['status_kepegawaian']) ?>
      </p>
    </div>
  </div>
  <div class="page-actions">
    <a href="index.php?page=dosen" class="btn btn-outline"><i data-lucide="arrow-left"></i> Kembali</a>
  </div>
</div>

<!-- 8 Tab Navigasi -->
<div class="tabs-nav">
  <?php foreach ($tabs as $key => $info): ?>
    <a href="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=<?= $key ?>"
       class="tab-link <?= $tab === $key ? 'active' : '' ?>">
      <i data-lucide="<?= $info['icon'] ?>" style="width:15px;height:15px;"></i>
      <?= e($info['label']) ?>
    </a>
  <?php endforeach; ?>
</div>

<?php if ($tab === 'profil'): ?>
  <div class="charts-grid">
    <div class="card col-span-6" style="margin-bottom:0;">
      <div class="card-header">
        <h3 class="card-title">Informasi Kepegawaian &amp; Kontak</h3>
      </div>
      <div class="card-body">
        <?php if ($canEdit): ?>
          <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=profil" data-loading>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_profil">
            <input type="hidden" name="redirect_tab" value="profil">
            <div class="form-group">
              <label>NIDN</label>
              <input type="text" class="form-control" value="<?= e($dosen['nidn']) ?>" disabled>
            </div>
            <div class="form-group">
              <label>Nama Lengkap dan Gelar <span class="req">*</span></label>
              <input type="text" name="nama_dosen" class="form-control" value="<?= e($dosen['nama_dosen']) ?>" required>
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label>Email UPI <span class="req">*</span></label>
                <input type="email" name="email" class="form-control" value="<?= e($dosen['email']) ?>" required>
              </div>
              <div class="form-group">
                <label>Status Kepegawaian</label>
                <select name="status_kepegawaian" class="form-select">
                  <?php foreach (['Dosen Tetap PNS','Dosen Tetap Non-PNS','PPPK','Dosen Tidak Tetap'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $dosen['status_kepegawaian'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label>Program Studi</label>
              <select name="id_prodi" class="form-select">
                <?php foreach ($prodiList as $pr): ?>
                  <option value="<?= $pr['id_prodi'] ?>" <?= (int)$dosen['id_prodi'] === (int)$pr['id_prodi'] ? 'selected' : '' ?>>
                    <?= e($pr['jenjang'] . ' ' . $pr['nama_prodi']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn btn-primary"><i data-lucide="save"></i> Simpan Profil Utama</button>
          </form>
        <?php else: ?>
          <table class="data-table">
            <tr><th style="width:180px;">NIDN</th><td><code><?= e($dosen['nidn']) ?></code></td></tr>
            <tr><th>Nama Dosen</th><td><strong><?= e($dosen['nama_dosen']) ?></strong></td></tr>
            <tr><th>Email</th><td><?= e($dosen['email']) ?></td></tr>
            <tr><th>Program Studi</th><td><?= e($dosen['jenjang_prodi'] . ' ' . $dosen['nama_prodi']) ?></td></tr>
            <tr><th>Jabatan Fungsional</th><td><?= e($dosen['jabatan_fungsional_terakhir']) ?></td></tr>
            <tr><th>Pendidikan Terakhir</th><td><?= e($dosen['pendidikan_terakhir']) ?></td></tr>
            <tr><th>Status Kepegawaian</th><td><?= statusBadge($dosen['status_kepegawaian']) ?></td></tr>
          </table>
        <?php endif; ?>
      </div>
    </div>

    <div class="card col-span-6" style="margin-bottom:0;">
      <div class="card-header">
        <h3 class="card-title">Identitas Indeks Akademik &amp; Ringkasan</h3>
      </div>
      <div class="card-body">
        <table class="data-table">
          <tr><th style="width:170px;">Fokus Keilmuan</th><td><?= e($extIds['fokus']) ?></td></tr>
          <tr><th>SINTA ID</th><td><span class="badge badge-primary"><?= e($extIds['sinta_id']) ?></span></td></tr>
          <tr><th>Scopus ID</th><td><code><?= e($extIds['scopus_id']) ?></code></td></tr>
          <tr><th>Google Scholar ID</th><td><code><?= e($extIds['scholar_id']) ?></code></td></tr>
          <tr><th>ORCID</th><td><code><?= e($extIds['orcid']) ?></code></td></tr>
          <tr><th>Publikasi Tercatat</th><td><strong><?= (int)($kinerja['total_publikasi'] ?? 0) ?></strong> karya</td></tr>
          <tr><th>HKI Tercatat</th><td><strong><?= (int)($kinerja['total_hki'] ?? 0) ?></strong> kekayaan intelektual</td></tr>
        </table>
      </div>
    </div>
  </div>

<?php elseif ($tab === 'pendidikan'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Riwayat Pendidikan Formal</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddPendidikan')"><i data-lucide="plus"></i> Tambah Pendidikan</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Jenjang</th><th>Bidang Studi</th><th>Perguruan Tinggi</th><th>Tahun Lulus</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php if (empty($riwayatPendidikan)): ?>
            <tr><td colspan="6"><div class="empty-state"><h4>Belum ada riwayat pendidikan</h4></div></td></tr>
          <?php else: foreach ($riwayatPendidikan as $i => $rp): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><span class="badge badge-primary"><?= e($rp['jenjang']) ?></span></td>
              <td><strong><?= e($rp['bidang_studi']) ?></strong></td>
              <td><?= e($rp['perguruan_tinggi']) ?></td>
              <td><?= e($rp['tahun_lulus']) ?></td>
              <?php if ($canEdit): ?>
                <td>
                  <form id="delPend_<?= $rp['id_pendidikan'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=pendidikan">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="del_pendidikan">
                    <input type="hidden" name="redirect_tab" value="pendidikan">
                    <input type="hidden" name="id_pendidikan" value="<?= $rp['id_pendidikan'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPend_<?= $rp['id_pendidikan'] ?>', '<?= e($rp['jenjang'] . ' ' . $rp['perguruan_tinggi']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddPendidikan">
    <div class="modal-dialog">
      <div class="modal-header"><h3>Tambah Riwayat Pendidikan</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPendidikan')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=pendidikan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_pendidikan"><input type="hidden" name="redirect_tab" value="pendidikan">
        <div class="modal-body">
          <div class="form-grid">
            <div class="form-group"><label>Jenjang</label><select name="jenjang" class="form-select"><option>S1</option><option>S2</option><option>S3</option><option>Profesi</option></select></div>
            <div class="form-group"><label>Tahun Lulus</label><input type="number" name="tahun_lulus" class="form-control" min="1970" max="2030" required></div>
          </div>
          <div class="form-group"><label>Bidang Studi</label><input type="text" name="bidang_studi" class="form-control" required></div>
          <div class="form-group"><label>Perguruan Tinggi</label><input type="text" name="perguruan_tinggi" class="form-control" required></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPendidikan')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'jabfung'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Riwayat Jabatan Fungsional Akademik</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddJabfung')"><i data-lucide="plus"></i> Tambah Jabatan Fungsional</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Jabatan Fungsional</th><th>Angka Kredit Min.</th><th>TMT Jabatan</th><th>Nomor SK</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($riwayatJabfung as $i => $rj): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><span class="badge badge-primary"><?= e($rj['nama_jabfung']) ?></span></td>
              <td><?= (int)$rj['angka_kredit_min'] ?> KUM</td>
              <td><?= formatDateId($rj['tmt_jabatan']) ?></td>
              <td><code><?= e($rj['nomor_sk']) ?></code></td>
              <?php if ($canEdit): ?>
                <td>
                  <form id="delJf_<?= $rj['id_jabfung'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=jabfung">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_jabfung"><input type="hidden" name="redirect_tab" value="jabfung"><input type="hidden" name="id_jabfung" value="<?= $rj['id_jabfung'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delJf_<?= $rj['id_jabfung'] ?>', '<?= e($rj['nama_jabfung']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddJabfung">
    <div class="modal-dialog">
      <div class="modal-header"><h3>Tambah Riwayat Jabatan Fungsional</h3><button type="button" class="modal-close" onclick="closeModal('modalAddJabfung')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=jabfung" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_jabfung"><input type="hidden" name="redirect_tab" value="jabfung">
        <div class="modal-body">
          <div class="form-group"><label>Jabatan Fungsional</label><select name="id_jabfung" class="form-select"><?php foreach ($allJabfung as $jf): ?><option value="<?= $jf['id_jabfung'] ?>"><?= e($jf['nama_jabfung']) ?> (<?= $jf['angka_kredit_min'] ?> KUM)</option><?php endforeach; ?></select></div>
          <div class="form-grid">
            <div class="form-group"><label>TMT Jabatan</label><input type="date" name="tmt_jabatan" class="form-control" required></div>
            <div class="form-group"><label>Nomor SK</label><input type="text" name="nomor_sk" class="form-control" required></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddJabfung')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'keahlian'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Bidang Keahlian Dosen</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddKeahlian')"><i data-lucide="plus"></i> Tambah Keahlian</button>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (empty($keahlianDosen)): ?>
        <div class="empty-state"><h4>Belum ada bidang keahlian tercatat</h4></div>
      <?php else: ?>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
          <?php foreach ($keahlianDosen as $kd): ?>
            <div style="display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:10px;background:var(--soft-blue);color:var(--navy);font-weight:600;border:1px solid #bfdbfe;">
              <span><?= e($kd['nama_keahlian']) ?></span>
              <?php if ($canEdit): ?>
                <form id="delKeahlian_<?= $kd['id_keahlian'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=keahlian" style="display:inline;">
                  <?= csrfField() ?><input type="hidden" name="action" value="del_keahlian"><input type="hidden" name="redirect_tab" value="keahlian"><input type="hidden" name="id_keahlian" value="<?= $kd['id_keahlian'] ?>">
                  <button type="button" style="border:none;background:transparent;color:var(--danger);cursor:pointer;font-weight:700;" onclick="confirmDelete('delKeahlian_<?= $kd['id_keahlian'] ?>', '<?= e($kd['nama_keahlian']) ?>')">&times;</button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddKeahlian">
    <div class="modal-dialog modal-sm">
      <div class="modal-header"><h3>Tambah Bidang Keahlian</h3><button type="button" class="modal-close" onclick="closeModal('modalAddKeahlian')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=keahlian" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_keahlian"><input type="hidden" name="redirect_tab" value="keahlian">
        <div class="modal-body">
          <div class="form-group"><label>Bidang Keahlian</label><select name="id_keahlian" class="form-select"><?php foreach ($allKeahlian as $ak): ?><option value="<?= $ak['id_keahlian'] ?>"><?= e($ak['nama_keahlian']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddKeahlian')">Batal</button><button type="submit" class="btn btn-primary">Tambahkan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'sertifikasi'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Sertifikasi Profesi &amp; Kompetensi</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddSertifikasi')"><i data-lucide="plus"></i> Tambah Sertifikasi</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Nama Sertifikasi</th><th>Lembaga Penerbit</th><th>Nomor Sertifikat</th><th>Tanggal Terbit</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($sertifikasiList as $i => $sr): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= e($sr['nama_sertifikasi']) ?></strong></td>
              <td><?= e($sr['lembaga_penerbit']) ?></td>
              <td><code><?= e($sr['nomor_sertifikat']) ?></code></td>
              <td><?= formatDateId($sr['tanggal_terbit']) ?></td>
              <?php if ($canEdit): ?>
                <td>
                  <form id="delSert_<?= $sr['id_sertifikasi'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=sertifikasi">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_sertifikasi"><input type="hidden" name="redirect_tab" value="sertifikasi"><input type="hidden" name="id_sertifikasi" value="<?= $sr['id_sertifikasi'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delSert_<?= $sr['id_sertifikasi'] ?>', '<?= e($sr['nama_sertifikasi']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddSertifikasi">
    <div class="modal-dialog">
      <div class="modal-header"><h3>Tambah Sertifikasi</h3><button type="button" class="modal-close" onclick="closeModal('modalAddSertifikasi')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=sertifikasi" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_sertifikasi"><input type="hidden" name="redirect_tab" value="sertifikasi">
        <div class="modal-body">
          <div class="form-group"><label>Nama Sertifikasi</label><input type="text" name="nama_sertifikasi" class="form-control" required></div>
          <div class="form-group"><label>Lembaga Penerbit</label><input type="text" name="lembaga_penerbit" class="form-control" required></div>
          <div class="form-grid">
            <div class="form-group"><label>Nomor Sertifikat</label><input type="text" name="nomor_sertifikat" class="form-control" required></div>
            <div class="form-group"><label>Tanggal Terbit</label><input type="date" name="tanggal_terbit" class="form-control" required></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddSertifikasi')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'pelatihan'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Riwayat Pelatihan &amp; Workshop</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddPelatihan')"><i data-lucide="plus"></i> Tambah Pelatihan</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Nama Pelatihan</th><th>Penyelenggara</th><th>Tahun</th><th>Durasi</th><th>Nomor Sertifikat</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($pelatihanDosen as $i => $pl): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= e($pl['nama_pelatihan']) ?></strong></td>
              <td><?= e($pl['penyelenggara']) ?></td>
              <td><?= e($pl['tahun']) ?></td>
              <td><?= (int)$pl['durasi_jam'] ?> JP</td>
              <td><code><?= e($pl['nomor_sertifikat']) ?></code></td>
              <?php if ($canEdit): ?>
                <td>
                  <form id="delPel_<?= $pl['id_pelatihan'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=pelatihan">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_pelatihan"><input type="hidden" name="redirect_tab" value="pelatihan"><input type="hidden" name="id_pelatihan" value="<?= $pl['id_pelatihan'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delPel_<?= $pl['id_pelatihan'] ?>', '<?= e($pl['nama_pelatihan']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddPelatihan">
    <div class="modal-dialog">
      <div class="modal-header"><h3>Tambah Keikutsertaan Pelatihan</h3><button type="button" class="modal-close" onclick="closeModal('modalAddPelatihan')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=pelatihan" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_pelatihan"><input type="hidden" name="redirect_tab" value="pelatihan">
        <div class="modal-body">
          <div class="form-group"><label>Pelatihan</label><select name="id_pelatihan" class="form-select"><?php foreach ($allPelatihan as $ap): ?><option value="<?= $ap['id_pelatihan'] ?>"><?= e($ap['nama_pelatihan']) ?> (<?= $ap['tahun'] ?>)</option><?php endforeach; ?></select></div>
          <div class="form-group"><label>Nomor Sertifikat</label><input type="text" name="nomor_sertifikat" class="form-control" required></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddPelatihan')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'tugas'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Tugas Tambahan &amp; Jabatan Struktural</h3>
      <?php if ($canEdit): ?>
        <button type="button" class="btn btn-primary btn-sm" onclick="openModal('modalAddTugas')"><i data-lucide="plus"></i> Tambah Tugas Tambahan</button>
      <?php endif; ?>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>No</th><th>Nama Jabatan / Penugasan</th><th>Nomor SK</th><th>Tanggal Mulai</th><th>Tanggal Selesai</th><?php if ($canEdit): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
          <?php foreach ($tugasTambahan as $i => $tt): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= e($tt['nama_jabatan']) ?></strong></td>
              <td><code><?= e($tt['nomor_sk']) ?></code></td>
              <td><?= formatDateId($tt['tanggal_mulai']) ?></td>
              <td><?= $tt['tanggal_selesai'] ? formatDateId($tt['tanggal_selesai']) : '<span class="badge badge-success">Aktif / Tetap</span>' ?></td>
              <?php if ($canEdit): ?>
                <td>
                  <form id="delTugas_<?= $tt['id_tugas'] ?>" method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=tugas">
                    <?= csrfField() ?><input type="hidden" name="action" value="del_tugas"><input type="hidden" name="redirect_tab" value="tugas"><input type="hidden" name="id_tugas" value="<?= $tt['id_tugas'] ?>">
                    <button type="button" class="btn btn-danger btn-sm" onclick="confirmDelete('delTugas_<?= $tt['id_tugas'] ?>', '<?= e($tt['nama_jabatan']) ?>')"><i data-lucide="trash-2"></i></button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php if ($canEdit): ?>
  <div class="modal-backdrop" id="modalAddTugas">
    <div class="modal-dialog">
      <div class="modal-header"><h3>Tambah Tugas Tambahan</h3><button type="button" class="modal-close" onclick="closeModal('modalAddTugas')">&times;</button></div>
      <form method="post" action="index.php?page=dosen_detail&nidn=<?= urlencode($nidn) ?>&tab=tugas" data-loading>
        <?= csrfField() ?><input type="hidden" name="action" value="add_tugas"><input type="hidden" name="redirect_tab" value="tugas">
        <div class="modal-body">
          <div class="form-group"><label>Nama Jabatan / Penugasan</label><input type="text" name="nama_jabatan" class="form-control" required></div>
          <div class="form-group"><label>Nomor SK</label><input type="text" name="nomor_sk" class="form-control" required></div>
          <div class="form-grid">
            <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-control" required></div>
            <div class="form-group"><label>Tanggal Selesai (Opsional)</label><input type="date" name="tanggal_selesai" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalAddTugas')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
      </form>
    </div>
  </div>
  <?php endif; ?>

<?php elseif ($tab === 'tridharma'): ?>
  <div class="stats-grid">
    <div class="stat-card"><div><div class="stat-label">Kelas Diampu</div><div class="stat-value"><?= (int)$kinerja['total_kelas'] ?></div></div><div class="stat-icon navy"><i data-lucide="book-open"></i></div></div>
    <div class="stat-card"><div><div class="stat-label">Bimbingan TA</div><div class="stat-value"><?= (int)$kinerja['total_bimbingan'] ?></div></div><div class="stat-icon blue"><i data-lucide="graduation-cap"></i></div></div>
    <div class="stat-card"><div><div class="stat-label">Penelitian</div><div class="stat-value"><?= (int)$kinerja['total_penelitian'] ?></div></div><div class="stat-icon blue"><i data-lucide="microscope"></i></div></div>
    <div class="stat-card"><div><div class="stat-label">Pengabdian</div><div class="stat-value"><?= (int)$kinerja['total_pengabdian'] ?></div></div><div class="stat-icon gold"><i data-lucide="heart-handshake"></i></div></div>
    <div class="stat-card"><div><div class="stat-label">Publikasi</div><div class="stat-value"><?= (int)$kinerja['total_publikasi'] ?></div></div><div class="stat-icon green"><i data-lucide="file-text"></i></div></div>
    <div class="stat-card"><div><div class="stat-label">HKI</div><div class="stat-value"><?= (int)$kinerja['total_hki'] ?></div></div><div class="stat-icon orange"><i data-lucide="award"></i></div></div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Riwayat Pengajaran Kelas</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Tahun Akademik</th><th>Kode MK</th><th>Mata Kuliah</th><th>Kelas</th><th>Peran</th><th>SKS Ekuivalen</th></tr></thead>
        <tbody>
          <?php foreach ($pengajaranList as $pg): ?>
            <tr>
              <td><?= e($pg['tahun_ajaran'] . ' ' . $pg['semester']) ?></td>
              <td><code><?= e($pg['kode_mk']) ?></code></td>
              <td><strong><?= e($pg['nama_mk']) ?></strong></td>
              <td><?= e($pg['nama_kelas']) ?></td>
              <td><span class="badge badge-info"><?= e($pg['peran_pengampu']) ?></span></td>
              <td><?= number_format((float)$pg['sks_ekuivalen'], 2) ?> SKS</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Daftar Publikasi Ilmiah</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Tahun</th><th>Judul Publikasi</th><th>Media Publikasi</th><th>Peringkat</th><th>Urutan Penulis</th><th>DOI</th></tr></thead>
        <tbody>
          <?php foreach ($publikasiList as $pb): ?>
            <tr>
              <td><?= e($pb['tahun_terbit']) ?></td>
              <td><strong><?= e($pb['judul_publikasi']) ?></strong></td>
              <td><?= e($pb['nama_media']) ?></td>
              <td><span class="badge badge-primary"><?= e($pb['peringkat_indeks']) ?></span></td>
              <td>Penulis ke-<?= (int)$pb['urutan_penulis'] ?></td>
              <td><code><?= e($pb['doi']) ?></code></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3 class="card-title">Daftar Penelitian &amp; Pengabdian Masyarakat</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Jenis</th><th>Tahun</th><th>Judul Kegiatan</th><th>Sumber Dana</th><th>Dana</th><th>Peran</th></tr></thead>
        <tbody>
          <?php foreach ($penelitianList as $pn): ?>
            <tr>
              <td><span class="badge badge-primary">Penelitian</span></td>
              <td><?= e($pn['tahun_pelaksanaan']) ?></td>
              <td><strong><?= e($pn['judul_penelitian']) ?></strong></td>
              <td><?= e($pn['nama_sumber']) ?></td>
              <td><?= formatRupiah($pn['besar_dana']) ?></td>
              <td><?= e($pn['peran']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php foreach ($pkmList as $pk): ?>
            <tr>
              <td><span class="badge badge-gold">Pengabdian</span></td>
              <td><?= e($pk['tahun_pelaksanaan']) ?></td>
              <td><strong><?= e($pk['judul_pkm']) ?></strong> (<?= e($pk['lokasi']) ?>)</td>
              <td><?= e($pk['nama_sumber']) ?></td>
              <td><?= formatRupiah($pk['besar_dana']) ?></td>
              <td><?= e($pk['peran']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php if (!empty($hkiList)): ?>
  <div class="card">
    <div class="card-header"><h3 class="card-title">Daftar Hak Kekayaan Intelektual (HKI)</h3></div>
    <div class="table-responsive">
      <table class="data-table">
        <thead><tr><th>Tahun</th><th>Judul Karya HKI</th><th>Jenis HKI</th><th>Nomor Pencatatan</th><th>Urutan Pencipta</th></tr></thead>
        <tbody>
          <?php foreach ($hkiList as $hk): ?>
            <tr>
              <td><?= e($hk['tahun']) ?></td>
              <td><strong><?= e($hk['judul_hki']) ?></strong></td>
              <td><span class="badge badge-info"><?= e($hk['jenis_hki']) ?></span></td>
              <td><code><?= e($hk['nomor_pencatatan']) ?></code></td>
              <td>Pencipta ke-<?= (int)$hk['urutan_pencipta'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?php endif; ?>
<?php endif; ?>

<?php renderFooter(); ?>
