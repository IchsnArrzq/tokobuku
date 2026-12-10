<?php

declare(strict_types=1);

function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return $_SESSION['user'];
}

function load_user_permissions(int $roleId): array
{
    $stmt = db()->prepare(
        'SELECT p.kode
         FROM permissions p
         INNER JOIN role_permissions rp ON rp.permission_id = p.id
         WHERE rp.role_id = :role_id
         ORDER BY p.kode ASC'
    );
    $stmt->execute(['role_id' => $roleId]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT u.id, u.nama, u.email, u.password, u.role_id, r.nama AS role_nama
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.email = :email
         LIMIT 1'
    );
    $stmt->execute(['email' => trim($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $rehashStmt = db()->prepare('UPDATE users SET password = :password WHERE id = :id');
        $rehashStmt->execute([
            'password' => $newHash,
            'id' => (int) $user['id'],
        ]);
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nama' => $user['nama'],
        'email' => $user['email'],
        'role_id' => (int) $user['role_id'],
        'role_nama' => $user['role_nama'],
    ];
    $_SESSION['permissions'] = load_user_permissions((int) $user['role_id']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return true;
}

function refresh_session_permissions(bool $force = false): void
{
    static $refreshed = false;

    if (!is_logged_in()) {
        return;
    }

    if ($refreshed && !$force) {
        return;
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.nama, u.email, u.role_id, r.nama AS role_nama
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => (int) $_SESSION['user']['id']]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        return;
    }

    $_SESSION['user']['nama'] = $user['nama'];
    $_SESSION['user']['email'] = $user['email'];
    $_SESSION['user']['role_id'] = (int) $user['role_id'];
    $_SESSION['user']['role_nama'] = $user['role_nama'];
    $_SESSION['permissions'] = load_user_permissions((int) $user['role_id']);
    $refreshed = true;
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

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function require_login(): void
{
    refresh_session_permissions();

    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        redirect('login.php');
    }
}

function can(string $kode): bool
{
    if (!is_logged_in()) {
        return false;
    }

    $permissions = $_SESSION['permissions'] ?? [];
    return is_array($permissions) && in_array($kode, $permissions, true);
}

function can_any(array $kodes): bool
{
    foreach ($kodes as $kode) {
        if (can((string) $kode)) {
            return true;
        }
    }

    return false;
}

function require_permission(string $kode): void
{
    require_login();

    if (!can($kode)) {
        render_forbidden('Anda tidak memiliki izin "' . $kode . '" untuk mengakses halaman atau aksi ini.');
    }
}
