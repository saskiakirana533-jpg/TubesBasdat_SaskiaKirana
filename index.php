<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/layout.php';

requireLogin();

$page = $_GET['page'] ?? 'dashboard';

$routes = [
    'dashboard'      => __DIR__ . '/pages/dashboard.php',
    'dosen'          => __DIR__ . '/pages/dosen.php',
    'dosen_detail'   => __DIR__ . '/pages/dosen_detail.php',
    'pendidikan'     => __DIR__ . '/pages/pendidikan.php',
    'penelitian'     => __DIR__ . '/pages/penelitian.php',
    'pengabdian'     => __DIR__ . '/pages/pengabdian.php',
    'publikasi'      => __DIR__ . '/pages/publikasi.php',
    'hki'            => __DIR__ . '/pages/hki.php',
    'bkd'            => __DIR__ . '/pages/bkd.php',
    'dokumen'        => __DIR__ . '/pages/dokumen.php',
    'prodi'          => __DIR__ . '/pages/prodi.php',
    'mk_kelas'       => __DIR__ . '/pages/mk_kelas.php',
    'mahasiswa'      => __DIR__ . '/pages/mahasiswa.php',
    'tahun_akademik' => __DIR__ . '/pages/tahun_akademik.php',
    'periode'        => __DIR__ . '/pages/periode.php',
    'pengguna'       => __DIR__ . '/pages/pengguna.php',
    'laporan'        => __DIR__ . '/pages/laporan.php',
    'pengaturan'     => __DIR__ . '/pages/pengaturan.php',
    'search'         => __DIR__ . '/pages/search.php',
];

if (!isset($routes[$page]) || !file_exists($routes[$page])) {
    $page = 'dashboard';
}

require $routes[$page];
