<?php
/**
 * Konfigurasi koneksi MySQL menggunakan user aplikasi khusus (bukan root).
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'db_simpati_upi');
define('DB_USER', 'simpati_app');
define('DB_PASS', 'SimpatiUpi#2026!');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}
