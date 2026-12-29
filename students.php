<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
if (!is_admin()) {
    set_flash('error', 'Chỉ quản trị viên mới có quyền truy cập trang này.');
    redirect('index.php');
}
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $studentCode = strtoupper(trim((string)($_POST['student_code'] ?? '')));
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $gender = (string)($_POST['gender'] ?? 'Nam');
        $dob = trim((string)($_POST['dob'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $idCard = trim((string)($_POST['id_card'] ?? ''));
        $className = trim((string)($_POST['class_name'] ?? ''));
        $hometown = trim((string)($_POST['hometown'] ?? ''));

        if ($studentCode === '' || $fullName === '') {
            set_flash('error', 'Vui lòng nhập đầy đủ Mã sinh viên và Họ tên.');
            redirect('students.php' . ($id > 0 ? '?edit=' . $id : ''));
        }
        if (!in_array($gender, ['Nam', 'Nữ'], true)) {
            $gender = 'Nam';
        }
        $dobVal = $dob !== '' ? $dob : null;

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE students SET student_code = ?, full_name = ?, gender = ?, dob = ?, phone = ?, email = ?, id_card = ?, class_name = ?, hometown = ? WHERE id = ?');
                $stmt->execute([
                    $studentCode, $fullName, $gender, $dobVal,
                    $phone !== '' ? $phone : null,
                    $email !== '' ? $email : null,
                    $idCard !== '' ? $idCard : null,
                    $className !== '' ? $className : null,
                    $hometown !== '' ? $hometown : null,
                    $id
                ]);
                set_flash('success', "Đã cập nhật hồ sơ sinh viên $fullName.");
            } else {
                $stmt = $pdo->prepare('INSERT INTO students (student_code, full_name, gender, dob, phone, email, id_card, class_name, hometown) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $studentCode, $fullName, $gender, $dobVal,
                    $phone !== '' ? $phone : null,
                    $email !== '' ? $email : null,
                    $idCard !== '' ? $idCard : null,
                    $className !== '' ? $className : null,
                    $hometown !== '' ? $hometown : null
                ]);
                set_flash('success', "Đã thêm sinh viên $fullName ($studentCode).");
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('error', "Mã sinh viên $studentCode đã tồn tại.");
            } else {
                set_flash('error', 'Lỗi CSDL: ' . $e->getMessage());
            }
        }
        redirect('students.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $check = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE student_id = ?');
            $check->execute([$id]);
            if ((int)$check->fetchColumn() > 0) {
                set_flash('error', 'Không thể xóa sinh viên đã có hợp đồng nội trú.');
            } else {
                $del = $pdo->prepare('DELETE FROM students WHERE id = ?');
                $del->execute([$id]);
                set_flash('success', 'Đã xóa hồ sơ sinh viên.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Không thể xóa sinh viên: ' . $e->getMessage());
        }
        redirect('students.php');
    }
}

$editStudent = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->execute([$editId]);
    $editStudent = $stmt->fetch() ?: null;
}

$q = trim((string)($_GET['q'] ?? ''));
$filterGender = (string)($_GET['gender'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(s.student_code LIKE ? OR s.full_name LIKE ? OR s.phone LIKE ? OR s.class_name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($filterGender, ['Nam', 'Nữ'], true)) {
    $where[] = 's.gender = ?';
    $params[] = $filterGender;
}

$sql = "
    SELECT s.*,
           (
             SELECT r.room_code
             FROM contracts c
             JOIN rooms r ON r.id = c.room_id
             WHERE c.student_id = s.id AND c.status = 'active'
             LIMIT 1
           ) AS current_room
    FROM students s
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY s.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$pageTitle = 'Quản lý sinh viên';
$activePage = 'students';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $editStudent ? 'Chỉnh sửa sinh viên: ' . e($editStudent['student_code']) : 'Thêm sinh viên mới' ?></h2>
    <?php if ($editStudent): ?>
      <a href="students.php" class="btn btn-secondary btn-sm">Hủy sửa</a>
    <?php endif; ?>
  </div>

  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editStudent['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group">
        <label for="student_code">Mã sinh viên *</label>
        <input type="text" id="student_code" name="student_code" placeholder="VD: SV2024007" required value="<?= e($editStudent['student_code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="full_name">Họ và tên *</label>
        <input type="text" id="full_name" name="full_name" required value="<?= e($editStudent['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="gender">Giới tính</label>
        <select id="gender" name="gender">
          <option value="Nam" <?= ($editStudent['gender'] ?? 'Nam') === 'Nam' ? 'selected' : '' ?>>Nam</option>
          <option value="Nữ" <?= ($editStudent['gender'] ?? '') === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
        </select>
      </div>
      <div class="form-group">
        <label for="dob">Ngày sinh</label>
        <input type="date" id="dob" name="dob" value="<?= e($editStudent['dob'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="phone">Số điện thoại</label>
        <input type="text" id="phone" name="phone" value="<?= e($editStudent['phone'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($editStudent['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="id_card">CCCD / CMND</label>
        <input type="text" id="id_card" name="id_card" value="<?= e($editStudent['id_card'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="class_name">Lớp / Khoa</label>
        <input type="text" id="class_name" name="class_name" placeholder="VD: CNTT-K65" value="<?= e($editStudent['class_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="hometown">Quê quán</label>
        <input type="text" id="hometown" name="hometown" value="<?= e($editStudent['hometown'] ?? '') ?>">
      </div>
    </div>

    <div style="margin-top: 14px;">
      <button type="submit" class="btn btn-primary"><?= $editStudent ? 'Lưu thay đổi' : 'Thêm sinh viên' ?></button>
    </div>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách sinh viên (<?= count($students) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm mã SV, tên, SĐT, lớp..." value="<?= e($q) ?>">
      <select name="gender">
        <option value="">Tất cả giới tính</option>
        <option value="Nam" <?= $filterGender === 'Nam' ? 'selected' : '' ?>>Nam</option>
        <option value="Nữ" <?= $filterGender === 'Nữ' ? 'selected' : '' ?>>Nữ</option>
      </select>
      <button type="submit" class="btn btn-secondary">Lọc</button>
      <?php if ($q !== '' || $filterGender !== ''): ?>
        <a href="students.php" class="btn btn-secondary">Xóa lọc</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã SV</th>
          <th>Họ và tên</th>
          <th>Giới tính</th>
          <th>Ngày sinh</th>
          <th>Lớp</th>
          <th>SĐT</th>
          <th>Phòng hiện tại</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($students)): ?>
          <tr><td colspan="8" class="muted">Không tìm thấy sinh viên phù hợp.</td></tr>
        <?php else: ?>
          <?php foreach ($students as $st): ?>
            <tr>
              <td><strong><?= e($st['student_code']) ?></strong></td>
              <td><?= e($st['full_name']) ?></td>
              <td><?= e($st['gender']) ?></td>
              <td><?= e(format_date_vn($st['dob'])) ?></td>
              <td><?= e($st['class_name'] ?? '-') ?></td>
              <td><?= e($st['phone'] ?? '-') ?></td>
              <td>
                <?php if (!empty($st['current_room'])): ?>
                  <span class="badge badge-success"><?= e($st['current_room']) ?></span>
                <?php else: ?>
                  <span class="badge badge-muted">Chưa xếp phòng</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="actions">
                  <a href="students.php?edit=<?= (int)$st['id'] ?>" class="btn btn-secondary btn-sm">Sửa</a>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa sinh viên <?= e($st['full_name']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$st['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
