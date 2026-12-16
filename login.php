<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (isLoggedIn()) {
    header('Location: index.php?page=dashboard');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Username/email dan password wajib diisi.';
    } elseif (attemptLogin($username, $password)) {
        setFlash('success', 'Selamat datang di SIMPATI UPI, ' . currentUser()['nama_tampil'] . '.');
        header('Location: index.php?page=dashboard');
        exit;
    } else {
        $error = 'Username/email atau password tidak sesuai.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - SIMPATI UPI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
<div class="login-page">
  <div class="login-left">
    <div class="login-left-content">
      <div style="display:flex;align-items:center;gap:12px;">
        <div class="brand-crest" style="width:44px;height:44px;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 2L3 7l9 5 9-5-9-5z"></path>
            <path d="M3 12l9 5 9-5"></path>
            <path d="M3 17l9 5 9-5"></path>
          </svg>
        </div>
        <div>
          <div style="font-size:19px;font-weight:700;letter-spacing:0.4px;">SIMPATI UPI</div>
          <div style="font-size:12px;color:#93c5fd;">FPMIPA &bull; Universitas Pendidikan Indonesia</div>
        </div>
      </div>

      <div class="login-illustration">
        <svg viewBox="0 0 420 260" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%;height:auto;">
          <rect x="20" y="24" width="380" height="210" rx="18" fill="rgba(255,255,255,0.06)" stroke="rgba(147,197,253,0.28)"/>
          <rect x="42" y="48" width="140" height="78" rx="10" fill="rgba(29,78,216,0.38)" stroke="rgba(147,197,253,0.4)"/>
          <circle cx="66" cy="74" r="11" fill="#F5B942"/>
          <rect x="86" y="67" width="76" height="8" rx="4" fill="#DBEAFE"/>
          <rect x="86" y="82" width="54" height="6" rx="3" fill="rgba(219,234,254,0.6)"/>
          <rect x="54" y="102" width="114" height="10" rx="5" fill="rgba(255,255,255,0.16)"/>

          <rect x="200" y="48" width="178" height="162" rx="10" fill="rgba(15,23,42,0.45)" stroke="rgba(147,197,253,0.3)"/>
          <rect x="218" y="68" width="90" height="8" rx="4" fill="#93C5FD"/>
          <rect x="218" y="160" width="22" height="32" rx="4" fill="#60A5FA"/>
          <rect x="250" y="138" width="22" height="54" rx="4" fill="#3B82F6"/>
          <rect x="282" y="116" width="22" height="76" rx="4" fill="#F5B942"/>
          <rect x="314" y="96" width="22" height="96" rx="4" fill="#16A34A"/>
          <rect x="346" y="124" width="16" height="68" rx="4" fill="#93C5FD"/>

          <rect x="42" y="142" width="140" height="68" rx="10" fill="rgba(255,255,255,0.08)" stroke="rgba(245,185,66,0.4)"/>
          <ellipse cx="72" cy="164" rx="18" ry="6" fill="#F5B942"/>
          <path d="M54 164v18c0 3.3 8 6 18 6s18-2.7 18-6v-18" stroke="#F5B942" stroke-width="2"/>
          <rect x="100" y="160" width="66" height="7" rx="3.5" fill="#DBEAFE"/>
          <rect x="100" y="174" width="48" height="6" rx="3" fill="rgba(219,234,254,0.55)"/>
        </svg>
      </div>

      <h1 style="font-size:28px;line-height:1.25;margin:0 0 12px;font-weight:700;">
        Sistem Informasi Manajemen Profil dan Kinerja Tri Dharma UPI
      </h1>
      <p style="font-size:15px;color:#dbeafe;margin:0;max-width:460px;">
        "Integrasi Data, Penguatan Kinerja, Mendukung Akreditasi."
      </p>
    </div>

    <div class="login-left-content" style="font-size:12.5px;color:#93c5fd;border-top:1px solid rgba(255,255,255,0.12);padding-top:16px;">
      Program Studi Ilmu Komputer &amp; Pendidikan Ilmu Komputer &bull; FPMIPA UPI &bull; 33 Entitas Basis Data Terintegrasi
    </div>
  </div>

  <div class="login-right">
    <div class="login-card">
      <div style="margin-bottom:22px;">
        <span class="badge badge-primary" style="margin-bottom:8px;">Portal Akademik Terpadu</span>
        <h2 style="margin:0 0 4px;font-size:22px;color:var(--navy);">Masuk ke SIMPATI UPI</h2>
        <p style="margin:0;color:var(--text-secondary);font-size:13px;">Gunakan akun Admin Prodi, Dosen, atau Pimpinan Prodi / Tim Mutu.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-error" style="margin-bottom:16px;padding:10px 12px;font-size:13px;">
          <span><?= e($error) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php" data-loading>
        <?= csrfField() ?>
        <div class="form-group">
          <label for="username">Username atau Email UPI <span class="req">*</span></label>
          <input type="text" id="username" name="username" class="form-control" required
                 placeholder="Contoh: admin.prodi atau munir@upi.edu"
                 value="<?= e($_POST['username'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="password">Password <span class="req">*</span></label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan password">
            <button type="button" class="password-toggle" id="togglePwdBtn" title="Tampilkan/Sembunyikan Password">
              <i data-lucide="eye" id="togglePwdIcon" style="width:17px;height:17px;"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;padding:10px 16px;font-size:14px;margin-top:6px;">
          <i data-lucide="log-in"></i> Masuk
        </button>
      </form>

      <div class="login-help-box">
        <div style="font-weight:700;color:var(--navy);margin-bottom:4px;">Informasi Bantuan Login (Password: <code>simpati123</code>)</div>
        <div>Klik salah satu peran untuk mengisi akun demo secara otomatis:</div>
        <div class="demo-btn-row">
          <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('admin.prodi')">Admin Prodi</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('munir')">Dosen (Prof. Munir)</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('lala.riza')">Dosen (Prof. Lala)</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('kaprodi.pilkom')">Pimpinan Prodi</button>
          <button type="button" class="btn btn-outline btn-sm" onclick="fillDemo('tim.mutu')">Tim Mutu</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) lucide.createIcons();
  const pwd = document.getElementById('password');
  const btn = document.getElementById('togglePwdBtn');
  btn.addEventListener('click', () => {
    const isHidden = pwd.type === 'password';
    pwd.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden
      ? '<i data-lucide="eye-off" style="width:17px;height:17px;"></i>'
      : '<i data-lucide="eye" style="width:17px;height:17px;"></i>';
    if (window.lucide) lucide.createIcons();
  });
});

function fillDemo(u) {
  document.getElementById('username').value = u;
  document.getElementById('password').value = 'simpati123';
}
</script>
</body>
</html>
