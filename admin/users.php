<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();
$myId = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('users.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $username = trim((string)($_POST['username'] ?? ''));
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $role = (string)($_POST['role'] ?? 'user');
        $status = (string)($_POST['status'] ?? 'active');
        $password = (string)($_POST['password'] ?? '');

        if (!in_array($role, ['admin', 'user'], true)) {
            $role = 'user';
        }
        if (!in_array($status, ['active', 'locked'], true)) {
            $status = 'active';
        }

        if ($username === '' || $fullName === '' || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            set_flash('error', 'Vui lòng nhập đầy đủ tên đăng nhập, họ tên và email hợp lệ.');
            redirect('users.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        try {
            if ($id > 0) {
                $upd = $pdo->prepare('UPDATE users SET username = ?, full_name = ?, email = ?, phone = ?, role = ?, status = ? WHERE id = ?');
                $upd->execute([$username, $fullName, $email !== '' ? $email : null, $phone !== '' ? $phone : null, $role, $status, $id]);
                set_flash('success', "Đã cập nhật tài khoản $username.");
            } else {
                if (strlen($password) < 6) {
                    set_flash('error', 'Mật khẩu tạo mới phải có ít nhất 6 ký tự.');
                    redirect('users.php');
                }
                $ins = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, email, phone, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$username, password_hash($password, PASSWORD_BCRYPT), $fullName, $email !== '' ? $email : null, $phone !== '' ? $phone : null, $role, $status]);
                set_flash('success', "Đã thêm tài khoản mới $username.");
            }
        } catch (PDOException $e) {
            set_flash('error', $e->getCode() === '23000' ? 'Tên đăng nhập hoặc email đã tồn tại.' : 'Lỗi CSDL: ' . $e->getMessage());
        }
        redirect('users.php');
    }

    if ($action === 'reset_password') {
        $id = (int)($_POST['id'] ?? 0);
        $newPassword = trim((string)($_POST['new_password'] ?? ''));
        if (strlen($newPassword) < 6) {
            set_flash('error', 'Mật khẩu reset phải có ít nhất 6 ký tự.');
            redirect('users.php');
        }
        $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_BCRYPT), $id]);
        set_flash('success', 'Đã reset mật khẩu cho tài khoản thành công.');
        redirect('users.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === $myId) {
            set_flash('error', 'Không thể tự xóa tài khoản Admin đang đăng nhập.');
            redirect('users.php');
        }
        try {
            $del = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $del->execute([$id]);
            set_flash('success', 'Đã xóa tài khoản.');
        } catch (PDOException $e) {
            set_flash('error', 'Không thể xóa tài khoản: ' . $e->getMessage());
        }
        redirect('users.php');
    }
}

$editUser = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editUser = $stmt->fetch() ?: null;
}

$q = trim((string)($_GET['q'] ?? ''));
$filterRole = (string)($_GET['role'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(username LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($filterRole, ['admin', 'user'], true)) {
    $where[] = 'role = ?';
    $params[] = $filterRole;
}

$sql = 'SELECT * FROM users';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Quản lý tài khoản';
$activeAdmin = 'users';
require __DIR__ . '/../includes/admin_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $editUser ? 'Chỉnh sửa tài khoản: ' . e($editUser['username']) : 'Thêm tài khoản mới' ?></h2>
    <?php if ($editUser): ?>
      <a href="users.php" class="btn btn-secondary btn-sm">Hủy sửa</a>
    <?php endif; ?>
  </div>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editUser['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="username">Tên đăng nhập *</label>
        <input type="text" id="username" name="username" required value="<?= e($editUser['username'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="full_name">Họ và tên *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= e($editUser['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($editUser['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="phone">Số điện thoại</label>
        <input type="text" id="phone" name="phone" value="<?= e($editUser['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="role">Quyền</label>
        <select id="role" name="role">
          <option value="user" <?= ($editUser['role'] ?? 'user') === 'user' ? 'selected' : '' ?>>Người dùng (user)</option>
          <option value="admin" <?= ($editUser['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Quản trị viên (admin)</option>
        </select>
      </div>
      <div class="form-group">
        <label for="status">Trạng thái</label>
        <select id="status" name="status">
          <option value="active" <?= ($editUser['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Hoạt động</option>
          <option value="locked" <?= ($editUser['status'] ?? '') === 'locked' ? 'selected' : '' ?>>Đã khóa</option>
        </select>
      </div>
      <?php if (!$editUser): ?>
        <div class="form-group">
          <label for="password">Mật khẩu (>= 6 ký tự) *</label>
          <input type="password" id="password" name="password" minlength="6" required>
        </div>
      <?php endif; ?>
    </div>
    <div style="margin-top: 14px;">
      <button type="submit" class="btn btn-primary"><?= $editUser ? 'Lưu thay đổi' : 'Thêm tài khoản' ?></button>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách tài khoản (<?= count($users) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm username, tên, email..." value="<?= e($q) ?>">
      <select name="role">
        <option value="">Tất cả quyền</option>
        <option value="admin" <?= $filterRole === 'admin' ? 'selected' : '' ?>>Admin</option>
        <option value="user" <?= $filterRole === 'user' ? 'selected' : '' ?>>Người dùng</option>
      </select>
      <button type="submit" class="btn btn-secondary">Lọc</button>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Tên đăng nhập</th>
          <th>Họ tên</th>
          <th>Email / SĐT</th>
          <th>Quyền</th>
          <th>Trạng thái</th>
          <th>Reset mật khẩu</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td><?= (int)$u['id'] ?></td>
            <td><strong><?= e($u['username']) ?></strong></td>
            <td><?= e($u['full_name']) ?></td>
            <td><?= e($u['email'] ?: '-') ?><br><span class="muted"><?= e($u['phone'] ?: '-') ?></span></td>
            <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-info' : 'badge-muted' ?>"><?= e($u['role']) ?></span></td>
            <td><span class="badge <?= $u['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= $u['status'] === 'active' ? 'Hoạt động' : 'Khóa' ?></span></td>
            <td>
              <form method="post" class="filter-bar" style="gap:6px;" onsubmit="return confirm('Reset mật khẩu cho <?= e($u['username']) ?>?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                <input type="password" name="new_password" placeholder="Mật khẩu mới" minlength="6" required style="min-width:120px; width:120px; padding:4px 8px; font-size:12px;">
                <button type="submit" class="btn btn-warning btn-sm">Reset</button>
              </form>
            </td>
            <td>
              <div class="actions">
                <a href="users.php?edit=<?= (int)$u['id'] ?>" class="btn btn-secondary btn-sm">Sửa</a>
                <?php if ((int)$u['id'] !== $myId): ?>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa tài khoản <?= e($u['username']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
