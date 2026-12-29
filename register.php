<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$old = ['username' => '', 'full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('register.php');

    $old['username'] = trim((string)($_POST['username'] ?? ''));
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['phone'] = trim((string)($_POST['phone'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    $captchaInput = trim((string)($_POST['captcha'] ?? ''));

    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $old['username'])) {
        $errors[] = 'Tên đăng nhập phải từ 4-30 ký tự (chữ cái, số hoặc dấu gạch dưới).';
    }
    if (mb_strlen($old['full_name']) < 2) {
        $errors[] = 'Họ tên phải có ít nhất 2 ký tự.';
    }
    if ($old['email'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9]{9,11}$/', $old['phone'])) {
        $errors[] = 'Số điện thoại phải gồm 9-11 chữ số.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Mật khẩu xác nhận không khớp.';
    }
    if (!verify_captcha($captchaInput, 'register')) {
        $errors[] = 'Mã CAPTCHA không chính xác.';
    }

    if (empty($errors)) {
        $pdo = get_db();
        $chk = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $chk->execute([$old['username'], $old['email']]);
        if ($chk->fetch()) {
            $errors[] = 'Tên đăng nhập hoặc email đã được sử dụng.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $ins = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, 'user', 'active')");
            $ins->execute([$old['username'], $hash, $old['full_name'], $old['email'], $old['phone'] !== '' ? $old['phone'] : null]);
            set_flash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
            redirect('login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Đăng ký - Phòng Trọ &amp; KTX ĐH Vinh</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <h1 class="login-title">Đăng ký tài khoản</h1>
    <p class="login-sub">Tạo tài khoản để đăng tin phòng trọ và bình luận</p>

    <?php if (!empty($errors)): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?>
          <div>• <?= e($err) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <?= csrf_field() ?>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="username">Tên đăng nhập *</label>
        <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" required>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="full_name">Họ và tên *</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="phone">Số điện thoại</label>
        <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="VD: 0912345678">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="password">Mật khẩu (tối thiểu 6 ký tự) *</label>
        <input type="password" id="password" name="password" minlength="6" required>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="confirm_password">Nhập lại mật khẩu *</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
      </div>
      <div class="form-group" style="margin-bottom: 16px;">
        <label for="captcha">Mã xác nhận (CAPTCHA) *</label>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
          <img id="regCaptchaImg" src="captcha.php?k=register&amp;t=<?= time() ?>" alt="CAPTCHA" style="height:40px; border-radius:6px;">
          <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('regCaptchaImg').src='captcha.php?k=register&refresh=1&t='+Date.now();">Đổi mã</button>
        </div>
        <input type="text" id="captcha" name="captcha" placeholder="Nhập 5 ký tự trong ảnh" maxlength="8" required>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Đăng ký ngay</button>
    </form>

    <div style="margin-top: 16px; display:flex; justify-content:space-between; font-size:13px;">
      <a href="index.php">← Về trang chủ</a>
      <span>Đã có tài khoản? <a href="login.php"><strong>Đăng nhập</strong></a></span>
    </div>
  </div>
</body>
</html>
