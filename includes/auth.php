<?php

require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id_pengguna']);
}

function login_user(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id_pengguna' => (int) $userRow['id_pengguna'],
        'nama'        => $userRow['nama'],
        'email'       => $userRow['email'],
        'role'        => $userRow['role'],
        'sub_role'    => $userRow['sub_role'] ?? null,
        'identitas'   => $userRow['identitas'] ?? null,
    ];
}

function refresh_session_user(int $userId): void
{
    $stmt = db()->prepare('SELECT id_pengguna, nama, email, role, sub_role, identitas FROM pengguna WHERE id_pengguna = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        $_SESSION['user'] = [
            'id_pengguna' => (int) $row['id_pengguna'],
            'nama'        => $row['nama'],
            'email'       => $row['email'],
            'role'        => $row['role'],
            'sub_role'    => $row['sub_role'],
            'identitas'   => $row['identitas'],
        ];
    }
}

function logout_user(): void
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

function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'admin'   => url('/admin/dashboard.php'),
        'petugas' => url('/petugas/dashboard.php'),
        default   => url('/pelapor/dashboard.php'),
    };
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect(url('/login.php'));
    }
}

function require_role(string|array $roles): void
{
    require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    $user = current_user();
    if (!$user || !in_array($user['role'], $allowed, true)) {
        set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect(dashboard_url_for_role($user['role'] ?? 'pelapor'));
    }
}

/**
 * Mengambil data record petugas untuk user dengan role 'petugas'
 */
function current_petugas(): ?array
{
    $user = current_user();
    if (!$user || $user['role'] !== 'petugas') {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM petugas WHERE id_pengguna = ? LIMIT 1');
    $stmt->execute([$user['id_pengguna']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * CSRF Protection
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        set_flash('danger', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('/index.php');
        redirect($referer);
    }
}

/**
 * Flash Messages
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}