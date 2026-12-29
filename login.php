<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('login.php');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $captchaInput = trim((string)($_POST['captcha'] ?? ''));

    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } elseif (!verify_captcha($captchaInput, 'login')) {
        $error = 'Mã CAPTCHA không chính xác. Vui lòng nhập lại.';
    } else {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, password_hash, full_name, email, phone, address, avatar, role, status FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string)$user['password_hash'])) {
            if (($user['status'] ?? 'active') !== 'active') {
                $error = 'Tài khoản này đang bị khóa. Vui lòng liên hệ quản trị viên.';
            } else {
                session_regenerate_id(true);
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
                redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
            }
        } else {
            $error = 'Sai tên đăng nhập hoặc mật khẩu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng nhập - Phòng Trọ &amp; KTX ĐH Vinh</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <h1 class="login-title">Đăng nhập hệ thống</h1>
    <p class="login-sub">Phòng Trọ &amp; Ký Túc Xá khu vực Đại học Vinh</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-group" style="margin-bottom: 14px;">
        <label for="username">Tên đăng nhập</label>
        <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus>
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label for="password">Mật khẩu</label>
        <input type="password" id="password" name="password" required>
      </div>
      <div class="form-group" style="margin-bottom: 18px;">
        <label for="captcha">Mã xác nhận (CAPTCHA)</label>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
          <img id="captchaImg" src="captcha.php?k=login&amp;t=<?= time() ?>" alt="CAPTCHA" style="height:40px; border-radius:6px;">
          <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('captchaImg').src='captcha.php?k=login&refresh=1&t='+Date.now();">Đổi mã</button>
        </div>
        <input type="text" id="captcha" name="captcha" placeholder="Nhập 5 ký tự trong ảnh" maxlength="8" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
    </form>

    <div style="margin-top: 16px; display:flex; justify-content:space-between; font-size:13px;">
      <a href="index.php">← Về trang chủ</a>
      <span>Chưa có tài khoản? <a href="register.php"><strong>Đăng ký</strong></a></span>
    </div>
  </div>
</body>
</html>
