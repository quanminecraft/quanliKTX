<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/helpers.php';

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return is_logged_in() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function require_login(string $loginUrl = 'login.php'): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Vui lòng đăng nhập để sử dụng chức năng này.');
        redirect($loginUrl);
    }
}

function require_admin(string $loginUrl = '../login.php'): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Vui lòng đăng nhập bằng tài khoản quản trị.');
        redirect($loginUrl);
    }
    if (!is_admin()) {
        set_flash('error', 'Bạn không có quyền truy cập khu vực quản trị.');
        redirect('../index.php');
    }
}

function refresh_session_user(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare('SELECT id, username, full_name, email, phone, address, avatar, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'full_name' => (string)$user['full_name'],
            'email' => (string)($user['email'] ?? ''),
            'phone' => (string)($user['phone'] ?? ''),
            'address' => (string)($user['address'] ?? ''),
            'avatar' => (string)($user['avatar'] ?? ''),
            'role' => (string)$user['role'],
        ];
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(string $fallbackUrl = ''): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        set_flash('error', 'Phiên làm việc không hợp lệ (CSRF token sai). Vui lòng thử lại.');
        $target = $fallbackUrl !== '' ? $fallbackUrl : basename((string)($_SERVER['PHP_SELF'] ?? 'index.php'));
        redirect($target);
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function generate_captcha(string $key = 'default'): string
{
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    $_SESSION['captcha'][$key] = $code;
    return $code;
}

function get_captcha(string $key = 'default'): string
{
    if (empty($_SESSION['captcha'][$key])) {
        return generate_captcha($key);
    }
    return (string)$_SESSION['captcha'][$key];
}

function verify_captcha(string $input, string $key = 'default'): bool
{
    $expected = (string)($_SESSION['captcha'][$key] ?? '');
    generate_captcha($key);
    return $expected !== '' && strcasecmp(trim($input), $expected) === 0;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
