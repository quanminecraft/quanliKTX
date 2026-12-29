<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$pdo = get_db();
$userId = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('profile.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));

        if (mb_strlen($fullName) < 2 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            set_flash('error', 'Họ tên tối thiểu 2 ký tự và email phải đúng định dạng.');
            redirect('profile.php');
        }

        $avatarPath = current_user()['avatar'] ?? '';
        if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = save_uploaded_image($_FILES['avatar'], 'avatars');
            if ($uploaded === null) {
                set_flash('error', 'Ảnh đại diện không hợp lệ (chỉ hỗ trợ JPG, PNG, WEBP, GIF <= 5MB).');
                redirect('profile.php');
            }
            $avatarPath = $uploaded;
        }

        try {
            $upd = $pdo->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, address = ?, avatar = ? WHERE id = ?');
            $upd->execute([
                $fullName,
                $email !== '' ? $email : null,
                $phone !== '' ? $phone : null,
                $address !== '' ? $address : null,
                $avatarPath !== '' ? $avatarPath : null,
                $userId,
            ]);
            refresh_session_user($pdo, $userId);
            set_flash('success', 'Đã cập nhật thông tin hồ sơ cá nhân.');
        } catch (PDOException $e) {
            set_flash('error', $e->getCode() === '23000' ? 'Email này đã được tài khoản khác sử dụng.' : 'Lỗi CSDL: ' . $e->getMessage());
        }
        redirect('profile.php');
    }

    if ($action === 'change_password') {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6 || $newPass !== $confirmPass) {
            set_flash('error', 'Mật khẩu mới phải từ 6 ký tự và khớp với xác nhận.');
            redirect('profile.php');
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPass, (string)$row['password_hash'])) {
            set_flash('error', 'Mật khẩu hiện tại không đúng.');
            redirect('profile.php');
        }

        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($newPass, PASSWORD_BCRYPT), $userId]);
        set_flash('success', 'Đã đổi mật khẩu thành công.');
        redirect('profile.php');
    }
}

refresh_session_user($pdo, $userId);
$user = current_user();

$pageTitle = 'Hồ sơ tài khoản';
$activeNav = '';
require __DIR__ . '/includes/public_top.php';
?>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Chỉnh sửa thông tin tài khoản</h2>
    </div>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_profile">

      <div style="display:flex; align-items:center; gap:16px; margin-bottom:16px;">
        <?php if (!empty($user['avatar']) && file_exists(__DIR__ . '/' . $user['avatar'])): ?>
          <img src="<?= e($user['avatar']) ?>" alt="Avatar" class="avatar-lg">
        <?php else: ?>
          <div class="avatar-lg" style="display:flex;align-items:center;justify-content:center;background:#e2e8f0;font-size:28px;font-weight:700;color:#475569;">
            <?= e(mb_strtoupper(mb_substr((string)$user['full_name'], 0, 1))) ?>
          </div>
        <?php endif; ?>
        <div class="form-group" style="flex:1;">
          <label for="avatar">Ảnh đại diện (JPG/PNG/WEBP, tối đa 5MB)</label>
          <input type="file" id="avatar" name="avatar" accept="image/*">
        </div>
      </div>

      <div class="form-group" style="margin-bottom: 12px;">
        <label>Tên đăng nhập</label>
        <input type="text" value="<?= e($user['username']) ?>" disabled>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="full_name">Họ và tên *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= e($user['full_name']) ?>">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($user['email'] ?? '') ?>">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="phone">Số điện thoại</label>
        <input type="text" id="phone" name="phone" value="<?= e($user['phone'] ?? '') ?>">
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label for="address">Địa chỉ</label>
        <input type="text" id="address" name="address" value="<?= e($user['address'] ?? '') ?>">
      </div>

      <button type="submit" class="btn btn-primary">Lưu thông tin</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Đổi mật khẩu</h2>
    </div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">

      <div class="form-group" style="margin-bottom: 12px;">
        <label for="current_password">Mật khẩu hiện tại *</label>
        <input type="password" id="current_password" name="current_password" required>
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="new_password">Mật khẩu mới (tối thiểu 6 ký tự) *</label>
        <input type="password" id="new_password" name="new_password" minlength="6" required>
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label for="confirm_password">Nhập lại mật khẩu mới *</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
      </div>
      <button type="submit" class="btn btn-warning">Cập nhật mật khẩu</button>
    </form>

    <hr style="border:none; border-top:1px solid var(--border); margin: 22px 0;">
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a href="my_posts.php" class="btn btn-secondary">Quản lý tin đăng &amp; bình luận</a>
      <a href="post_form.php" class="btn btn-primary">+ Đăng tin phòng mới</a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
