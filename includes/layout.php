<?php
/**
 * Layout utama SIMPATI UPI: Sidebar permanen/collapsible, Top Navbar, Notifikasi, dan Modal global.
 */

function renderHeader(string $title, array $breadcrumbs = [], string $activeMenu = 'dashboard'): void
{
    $user = currentUser();
    $pdo = getDB();

    // Notifikasi dokumen menunggu & perlu perbaikan dari database
    $notifDocs = $pdo->query("
        SELECT db.id_dokumen, db.jenis_dokumen, db.nama_berkas, db.status_verifikasi, db.tanggal_unggah, d.nama_dosen
        FROM dokumen_bukti db
        JOIN dosen d ON d.nidn = db.nidn
        WHERE db.status_verifikasi IN ('Menunggu', 'Perlu Perbaikan')
        ORDER BY db.tanggal_unggah DESC
        LIMIT 6
    ")->fetchAll();
    $notifCount = (int)$pdo->query("
        SELECT COUNT(*) FROM dokumen_bukti WHERE status_verifikasi IN ('Menunggu', 'Perlu Perbaikan')
    ")->fetchColumn();

    $flash = getFlash();
    $initials = getInitials($user['nama_tampil'] ?? 'SU');
    $globalQ = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> - SIMPATI UPI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="app-shell">
  <!-- SIDEBAR -->
  <aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
      <div class="brand-crest" title="UPI & FPMIPA">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2L3 7l9 5 9-5-9-5z"></path>
          <path d="M3 12l9 5 9-5"></path>
          <path d="M3 17l9 5 9-5"></path>
        </svg>
      </div>
      <div class="brand-text">
        <div class="brand-title">SIMPATI UPI <span class="brand-badge">FPMIPA</span></div>
        <div class="brand-subtitle">Sistem Informasi Tri Dharma</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-group-label">Overview</div>
      <a href="index.php?page=dashboard" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i data-lucide="layout-dashboard"></i>
        <span class="nav-label">Dashboard</span>
      </a>

      <div class="nav-group-label">Data Akademik</div>
      <a href="index.php?page=dosen" class="nav-item <?= $activeMenu === 'dosen' ? 'active' : '' ?>">
        <i data-lucide="users"></i>
        <span class="nav-label">Data Dosen</span>
      </a>
      <a href="index.php?page=pendidikan" class="nav-item <?= $activeMenu === 'pendidikan' ? 'active' : '' ?>">
        <i data-lucide="book-open"></i>
        <span class="nav-label">Pendidikan dan Pengajaran</span>
      </a>
      <a href="index.php?page=penelitian" class="nav-item <?= $activeMenu === 'penelitian' ? 'active' : '' ?>">
        <i data-lucide="microscope"></i>
        <span class="nav-label">Penelitian</span>
      </a>
      <a href="index.php?page=pengabdian" class="nav-item <?= $activeMenu === 'pengabdian' ? 'active' : '' ?>">
        <i data-lucide="heart-handshake"></i>
        <span class="nav-label">Pengabdian Masyarakat</span>
      </a>
      <a href="index.php?page=publikasi" class="nav-item <?= $activeMenu === 'publikasi' ? 'active' : '' ?>">
        <i data-lucide="file-text"></i>
        <span class="nav-label">Publikasi</span>
      </a>
      <a href="index.php?page=hki" class="nav-item <?= $activeMenu === 'hki' ? 'active' : '' ?>">
        <i data-lucide="award"></i>
        <span class="nav-label">Hak Kekayaan Intelektual</span>
      </a>
      <a href="index.php?page=bkd" class="nav-item <?= $activeMenu === 'bkd' ? 'active' : '' ?>">
        <i data-lucide="clipboard-check"></i>
        <span class="nav-label">Beban Kerja Dosen</span>
      </a>

      <div class="nav-group-label">Manajemen Data</div>
      <a href="index.php?page=dokumen" class="nav-item <?= $activeMenu === 'dokumen' ? 'active' : '' ?>">
        <i data-lucide="folder-check"></i>
        <span class="nav-label">Dokumen Bukti</span>
      </a>
      <a href="index.php?page=prodi" class="nav-item <?= $activeMenu === 'prodi' ? 'active' : '' ?>">
        <i data-lucide="building-2"></i>
        <span class="nav-label">Program Studi</span>
      </a>
      <a href="index.php?page=mk_kelas" class="nav-item <?= $activeMenu === 'mk_kelas' ? 'active' : '' ?>">
        <i data-lucide="library"></i>
        <span class="nav-label">Mata Kuliah dan Kelas</span>
      </a>
      <a href="index.php?page=mahasiswa" class="nav-item <?= $activeMenu === 'mahasiswa' ? 'active' : '' ?>">
        <i data-lucide="graduation-cap"></i>
        <span class="nav-label">Mahasiswa</span>
      </a>
      <a href="index.php?page=tahun_akademik" class="nav-item <?= $activeMenu === 'tahun_akademik' ? 'active' : '' ?>">
        <i data-lucide="calendar"></i>
        <span class="nav-label">Tahun Akademik</span>
      </a>
      <a href="index.php?page=periode" class="nav-item <?= $activeMenu === 'periode' ? 'active' : '' ?>">
        <i data-lucide="shield-check"></i>
        <span class="nav-label">Periode Akreditasi</span>
      </a>

      <div class="nav-group-label">Pengaturan</div>
      <?php if (isAdmin()): ?>
      <a href="index.php?page=pengguna" class="nav-item <?= $activeMenu === 'pengguna' ? 'active' : '' ?>">
        <i data-lucide="user-cog"></i>
        <span class="nav-label">Manajemen Pengguna</span>
      </a>
      <?php endif; ?>
      <a href="index.php?page=laporan" class="nav-item <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
        <i data-lucide="bar-chart-3"></i>
        <span class="nav-label">Laporan dan Rekapitulasi</span>
      </a>
      <a href="index.php?page=pengaturan" class="nav-item <?= $activeMenu === 'pengaturan' ? 'active' : '' ?>">
        <i data-lucide="settings"></i>
        <span class="nav-label">Pengaturan</span>
      </a>
      <a href="logout.php" class="nav-item nav-logout">
        <i data-lucide="log-out"></i>
        <span class="nav-label">Logout</span>
      </a>
    </nav>
  </aside>

  <!-- MAIN WRAPPER -->
  <div class="main-wrapper">
    <header class="top-navbar">
      <div class="navbar-left">
        <button class="sidebar-toggle-btn" id="sidebarToggleBtn" type="button" title="Ciutkan/Perluas Sidebar">
          <i data-lucide="panel-left"></i>
        </button>
        <div class="breadcrumb">
          <a href="index.php?page=dashboard">SIMPATI UPI</a>
          <?php foreach ($breadcrumbs as $idx => $bc): ?>
            <span>/</span>
            <?php if (!empty($bc['url']) && $idx < count($breadcrumbs) - 1): ?>
              <a href="<?= e($bc['url']) ?>"><?= e($bc['label']) ?></a>
            <?php else: ?>
              <span class="bc-current"><?= e($bc['label']) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="navbar-right">
        <form action="index.php" method="get" class="global-search-form">
          <input type="hidden" name="page" value="search">
          <i data-lucide="search" class="search-icon"></i>
          <input type="text" name="q" value="<?= e($globalQ) ?>" placeholder="Cari dosen, publikasi, HKI...">
        </form>

        <div class="notif-wrapper">
          <button class="icon-btn" id="notifToggleBtn" type="button" title="Notifikasi Verifikasi">
            <i data-lucide="bell"></i>
            <?php if ($notifCount > 0): ?>
              <span class="notif-dot"><?= $notifCount ?></span>
            <?php endif; ?>
          </button>
          <div class="notif-dropdown" id="notifDropdown">
            <div class="notif-header">
              <span>Status Dokumen Bukti</span>
              <span class="badge badge-warning"><?= $notifCount ?> Perhatian</span>
            </div>
            <?php if (empty($notifDocs)): ?>
              <div class="notif-item" style="color:var(--text-secondary);">Semua dokumen bukti telah terverifikasi.</div>
            <?php else: ?>
              <?php foreach ($notifDocs as $nd): ?>
                <a href="index.php?page=dokumen&status=<?= urlencode($nd['status_verifikasi']) ?>" class="notif-item">
                  <div style="display:flex;justify-content:space-between;gap:6px;margin-bottom:2px;">
                    <strong style="font-size:12px;color:var(--navy);"><?= e($nd['jenis_dokumen']) ?></strong>
                    <?= statusBadge($nd['status_verifikasi']) ?>
                  </div>
                  <div style="font-size:11.5px;color:var(--text-secondary);"><?= e($nd['nama_dosen']) ?> &bull; <?= formatDateId($nd['tanggal_unggah']) ?></div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div class="user-pill">
          <div class="user-avatar"><?= e($initials) ?></div>
          <div class="user-meta">
            <div class="user-name" title="<?= e($user['nama_tampil']) ?>"><?= e($user['nama_tampil']) ?></div>
            <div class="user-role"><?= e($user['peran']) ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="main-content">
      <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'error' : 'info') ?>" id="flashAlert">
          <span><?= e($flash['message']) ?></span>
          <button type="button" onclick="this.parentElement.remove()" style="border:none;background:transparent;cursor:pointer;font-size:16px;color:inherit;">&times;</button>
        </div>
      <?php endif; ?>
<?php
}

function renderFooter(): void
{
?>
    </main>
  </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop" id="deleteConfirmModal">
  <div class="modal-dialog modal-sm">
    <div class="modal-header">
      <h3>Konfirmasi Penghapusan</h3>
      <button type="button" class="modal-close" onclick="closeModal('deleteConfirmModal')">&times;</button>
    </div>
    <div class="modal-body">
      <p id="deleteConfirmText" style="margin:0;color:var(--text-dark);"></p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" onclick="closeModal('deleteConfirmModal')">Batal</button>
      <button type="button" class="btn btn-danger" id="deleteConfirmBtn">Ya, Hapus Data</button>
    </div>
  </div>
</div>

<!-- Modal Pratinjau PDF -->
<div class="modal-backdrop" id="pdfPreviewModal">
  <div class="modal-dialog modal-lg">
    <div class="modal-header">
      <h3 id="pdfPreviewTitle">Pratinjau Dokumen PDF</h3>
      <button type="button" class="modal-close" onclick="closeModal('pdfPreviewModal')">&times;</button>
    </div>
    <div class="modal-body" style="padding:0;height:68vh;">
      <iframe id="pdfPreviewFrame" src="" style="width:100%;height:100%;border:none;"></iframe>
    </div>
    <div class="modal-footer">
      <a id="pdfDownloadBtn" href="#" download class="btn btn-primary">
        <i data-lucide="download"></i> Unduh Berkas
      </a>
      <button type="button" class="btn btn-outline" onclick="closeModal('pdfPreviewModal')">Tutup</button>
    </div>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}
