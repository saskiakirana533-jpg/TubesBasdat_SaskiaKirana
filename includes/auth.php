<?php
/**
 * Manajemen sesi, autentikasi, CSRF, dan Role-Based Access Control (RBAC).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    return !empty($_SESSION['user']['id_pengguna']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function userRole(): string
{
    return $_SESSION['user']['peran'] ?? '';
}

function isAdmin(): bool
{
    return userRole() === 'Admin Prodi';
}

function isDosen(): bool
{
    return userRole() === 'Dosen';
}

function isPimpinan(): bool
{
    return userRole() === 'Pimpinan Prodi / Tim Mutu';
}

function canManageMaster(): bool
{
    return isAdmin();
}

function canVerifyDocument(): bool
{
    return isAdmin();
}

function canEditDosen(?string $nidn): bool
{
    if (isAdmin()) {
        return true;
    }
    if (isDosen() && $nidn !== null && ($_SESSION['user']['nidn'] ?? '') === $nidn) {
        return true;
    }
    return false;
}

function canManageTriDharma(): bool
{
    return isAdmin() || isDosen();
}

function requireRole(array $allowedRoles): void
{
    requireLogin();
    if (!in_array(userRole(), $allowedRoles, true)) {
        setFlash('error', 'Anda tidak memiliki hak akses untuk membuka halaman atau melakukan aksi tersebut.');
        header('Location: index.php?page=dashboard');
        exit;
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        setFlash('error', 'Sesi formulir tidak valid (CSRF). Silakan muat ulang halaman dan coba lagi.');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=dashboard'));
        exit;
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function attemptLogin(string $usernameOrEmail, string $password): bool
{
    $pdo = getDB();
    $sql = "SELECT p.id_pengguna, p.username, p.password_hash, p.peran, p.nidn,
                   d.nama_dosen, d.email, d.id_prodi
            FROM pengguna p
            LEFT JOIN dosen d ON d.nidn = p.nidn
            WHERE p.username = :u1 OR d.email = :u2
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':u1' => trim($usernameOrEmail), ':u2' => trim($usernameOrEmail)]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_pengguna' => (int)$user['id_pengguna'],
            'username'    => $user['username'],
            'peran'       => $user['peran'],
            'nidn'        => $user['nidn'],
            'nama_tampil' => $user['nama_dosen'] ?: formatRoleDisplayName($user['username'], $user['peran']),
            'email'       => $user['email'] ?? ($user['username'] . '@upi.edu'),
            'id_prodi'    => $user['id_prodi'] ? (int)$user['id_prodi'] : null,
        ];
        return true;
    }
    return false;
}

function formatRoleDisplayName(string $username, string $peran): string
{
    if ($username === 'admin.prodi') {
        return 'Admin Prodi FPMIPA UPI';
    }
    if ($username === 'tim.mutu') {
        return 'Tim Mutu Akreditasi FPMIPA';
    }
    return ucwords(str_replace(['.', '_'], ' ', $username)) . ' (' . $peran . ')';
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}
