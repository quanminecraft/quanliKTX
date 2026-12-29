<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$old = [
    'full_name' => $user['full_name'] ?? '',
    'email' => $user['email'] ?? '',
    'phone' => $user['phone'] ?? '',
    'subject' => trim((string)($_GET['subject'] ?? '')),
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('contact.php');
    $old['full_name'] = trim((string)($_POST['full_name'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $old['phone'] = trim((string)($_POST['phone'] ?? ''));
    $old['subject'] = trim((string)($_POST['subject'] ?? ''));
    $old['message'] = trim((string)($_POST['message'] ?? ''));

    if ($old['full_name'] === '' || !filter_var($old['email'], FILTER_VALIDATE_EMAIL) || $old['subject'] === '' || $old['message'] === '') {
        set_flash('error', 'Vui lòng nhập đầy đủ họ tên, email hợp lệ, tiêu đề và nội dung lời nhắn.');
    } else {
        $pdo = get_db();
        $ins = $pdo->prepare("INSERT INTO contacts (full_name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, 'new')");
        $ins->execute([
            $old['full_name'],
            $old['email'],
            $old['phone'] !== '' ? $old['phone'] : null,
            $old['subject'],
            $old['message'],
        ]);
        set_flash('success', 'Đã gửi lời nhắn liên hệ thành công! Ban quản trị sẽ phản hồi sớm.');
        redirect('contact.php');
    }
}

$pageTitle = 'Liên hệ';
$activeNav = 'contact';
require __DIR__ . '/includes/public_top.php';
?>

<div class="grid-2">
  <div class="card">
    <h1 class="card-title" style="font-size: 20px; margin-bottom: 14px;">Gửi lời nhắn liên hệ</h1>
    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="full_name">Họ và tên *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= e($old['full_name']) ?>">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" required value="<?= e($old['email']) ?>">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="phone">Số điện thoại</label>
        <input type="text" id="phone" name="phone" value="<?= e($old['phone']) ?>">
      </div>
      <div class="form-group" style="margin-bottom: 12px;">
        <label for="subject">Tiêu đề *</label>
        <input type="text" id="subject" name="subject" required value="<?= e($old['subject']) ?>">
      </div>
      <div class="form-group" style="margin-bottom: 14px;">
        <label for="message">Nội dung *</label>
        <textarea id="message" name="message" rows="5" required><?= e($old['message']) ?></textarea>
      </div>
      <button type="submit" class="btn btn-primary">Gửi liên hệ</button>
    </form>
  </div>

  <div class="card">
    <h2 class="card-title" style="margin-bottom: 12px;">Thông tin Ban quản lý</h2>
    <p><strong>Địa chỉ:</strong> 182 Lê Duẩn, phường Bến Thủy, TP Vinh, Nghệ An</p>
    <p><strong>Hotline hỗ trợ:</strong> 0912 000 001</p>
    <p><strong>Email:</strong> admin@ktxvinh.edu.vn</p>
    <p><strong>Giờ làm việc:</strong> Thứ 2 – Thứ 7 (07:30 – 17:30)</p>
    <iframe
      class="map-frame"
      loading="lazy"
      src="https://maps.google.com/maps?q=Dai+hoc+Vinh+182+Le+Duan+TP+Vinh&output=embed">
    </iframe>
  </div>
</div>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
