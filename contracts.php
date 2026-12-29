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

    if ($action === 'create') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $roomId = (int)($_POST['room_id'] ?? 0);
        $startDate = trim((string)($_POST['start_date'] ?? ''));
        $endDate = trim((string)($_POST['end_date'] ?? ''));
        $deposit = (int)($_POST['deposit'] ?? 0);
        $note = trim((string)($_POST['note'] ?? ''));

        if ($studentId <= 0 || $roomId <= 0 || $startDate === '' || $deposit < 0) {
            set_flash('error', 'Vui lòng chọn sinh viên, phòng và ngày bắt đầu hợp lệ.');
            redirect('contracts.php');
        }
        if ($endDate !== '' && $endDate < $startDate) {
            set_flash('error', 'Ngày kết thúc không được nhỏ hơn ngày bắt đầu.');
            redirect('contracts.php');
        }

        try {
            $pdo->beginTransaction();

            $stStmt = $pdo->prepare('SELECT id, full_name, gender FROM students WHERE id = ? FOR UPDATE');
            $stStmt->execute([$studentId]);
            $student = $stStmt->fetch();

            $rmStmt = $pdo->prepare('SELECT id, room_code, gender_policy, capacity, price_per_month, status FROM rooms WHERE id = ? FOR UPDATE');
            $rmStmt->execute([$roomId]);
            $room = $rmStmt->fetch();

            if (!$student || !$room) {
                $pdo->rollBack();
                set_flash('error', 'Sinh viên hoặc phòng không tồn tại.');
                redirect('contracts.php');
            }

            if ($room['status'] === 'maintenance') {
                $pdo->rollBack();
                set_flash('error', "Phòng {$room['room_code']} đang bảo trì, không thể xếp sinh viên.");
                redirect('contracts.php');
            }

            if ($room['gender_policy'] !== 'Nam/Nữ' && $student['gender'] !== $room['gender_policy']) {
                $pdo->rollBack();
                set_flash('error', "Giới tính sinh viên ({$student['gender']}) không khớp đối tượng phòng {$room['room_code']} ({$room['gender_policy']}).");
                redirect('contracts.php');
            }

            $stActive = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE student_id = ? AND status = 'active'");
            $stActive->execute([$studentId]);
            if ((int)$stActive->fetchColumn() > 0) {
                $pdo->rollBack();
                set_flash('error', "Sinh viên {$student['full_name']} đang có hợp đồng nội trú hiệu lực.");
                redirect('contracts.php');
            }

            $rmActive = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE room_id = ? AND status = 'active'");
            $rmActive->execute([$roomId]);
            if ((int)$rmActive->fetchColumn() >= (int)$room['capacity']) {
                $pdo->rollBack();
                set_flash('error', "Phòng {$room['room_code']} đã đủ số người tối đa.");
                redirect('contracts.php');
            }

            $contractCode = 'HD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $monthlyFee = (int)$room['price_per_month'];

            $ins = $pdo->prepare("
                INSERT INTO contracts (contract_code, student_id, room_id, start_date, end_date, monthly_fee, deposit, status, note)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', ?)
            ");
            $ins->execute([
                $contractCode,
                $studentId,
                $roomId,
                $startDate,
                $endDate !== '' ? $endDate : null,
                $monthlyFee,
                $deposit,
                $note !== '' ? $note : null
            ]);

            sync_room_status($pdo, $roomId);
            $pdo->commit();

            set_flash('success', "Đã lập hợp đồng $contractCode cho {$student['full_name']} vào phòng {$room['room_code']}.");
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Lỗi lập hợp đồng: ' . $e->getMessage());
        }
        redirect('contracts.php');
    }

    if ($action === 'end') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT id, room_id, contract_code FROM contracts WHERE id = ? AND status = 'active' FOR UPDATE");
            $stmt->execute([$id]);
            $contract = $stmt->fetch();

            if (!$contract) {
                $pdo->rollBack();
                set_flash('error', 'Không tìm thấy hợp đồng đang hiệu lực.');
                redirect('contracts.php');
            }

            $upd = $pdo->prepare("UPDATE contracts SET status = 'ended', end_date = COALESCE(end_date, CURDATE()) WHERE id = ?");
            $upd->execute([$id]);

            sync_room_status($pdo, (int)$contract['room_id']);
            $pdo->commit();

            set_flash('success', "Đã kết thúc hợp đồng {$contract['contract_code']} (sinh viên đã trả phòng).");
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Lỗi trả phòng: ' . $e->getMessage());
        }
        redirect('contracts.php');
    }
}

// Danh sach sinh vien chua co hop dong active
$unassignedStudents = $pdo->query("
    SELECT s.id, s.student_code, s.full_name, s.gender
    FROM students s
    WHERE NOT EXISTS (
        SELECT 1 FROM contracts c WHERE c.student_id = s.id AND c.status = 'active'
    )
    ORDER BY s.student_code ASC
")->fetchAll();

// Danh sach phong con cho trong
$availableRooms = $pdo->query("
    SELECT r.id, r.room_code, r.building, r.gender_policy, r.capacity, r.price_per_month,
           (SELECT COUNT(*) FROM contracts c WHERE c.room_id = r.id AND c.status = 'active') AS occupied
    FROM rooms r
    WHERE r.status = 'available'
    HAVING occupied < r.capacity
    ORDER BY r.building ASC, r.room_code ASC
")->fetchAll();

// Bo loc danh sach hop dong
$filterStatus = (string)($_GET['status'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));

$where = [];
$params = [];
if (in_array($filterStatus, ['active', 'ended'], true)) {
    $where[] = 'c.status = ?';
    $params[] = $filterStatus;
}
if ($q !== '') {
    $where[] = '(c.contract_code LIKE ? OR s.student_code LIKE ? OR s.full_name LIKE ? OR r.room_code LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$sql = "
    SELECT c.*, s.student_code, s.full_name, s.gender, r.room_code, r.building
    FROM contracts c
    JOIN students s ON s.id = c.student_id
    JOIN rooms r ON r.id = c.room_id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.status ASC, c.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contracts = $stmt->fetchAll();

$pageTitle = 'Hợp đồng nội trú';
$activePage = 'contracts';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Lập hợp đồng / Xếp phòng mới</h2>
  </div>

  <?php if (empty($unassignedStudents) || empty($availableRooms)): ?>
    <p class="muted">
      <?php if (empty($unassignedStudents)): ?>
        Tất cả sinh viên hiện đã có hợp đồng nội trú. Hãy <a href="students.php">thêm sinh viên mới</a>.
      <?php else: ?>
        Hiện không còn phòng trống. Hãy <a href="rooms.php">thêm phòng</a> hoặc kiểm tra trạng thái phòng.
      <?php endif; ?>
    </p>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <div class="form-grid">
        <div class="form-group">
          <label for="student_id">Sinh viên *</label>
          <select id="student_id" name="student_id" required>
            <option value="">-- Chọn sinh viên --</option>
            <?php foreach ($unassignedStudents as $st): ?>
              <option value="<?= (int)$st['id'] ?>">
                <?= e($st['student_code']) ?> - <?= e($st['full_name']) ?> (<?= e($st['gender']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="room_id">Phòng trống *</label>
          <select id="room_id" name="room_id" required>
            <option value="">-- Chọn phòng --</option>
            <?php foreach ($availableRooms as $rm): ?>
              <option value="<?= (int)$rm['id'] ?>">
                <?= e($rm['room_code']) ?> (<?= e($rm['building']) ?>, <?= e($rm['gender_policy']) ?>, <?= (int)$rm['occupied'] ?>/<?= (int)$rm['capacity'] ?>, <?= e(format_vnd((int)$rm['price_per_month'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="start_date">Ngày bắt đầu *</label>
          <input type="date" id="start_date" name="start_date" required value="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-group">
          <label for="end_date">Ngày kết thúc (dự kiến)</label>
          <input type="date" id="end_date" name="end_date">
        </div>

        <div class="form-group">
          <label for="deposit">Tiền đặt cọc (VNĐ)</label>
          <input type="number" id="deposit" name="deposit" min="0" step="10000" value="500000">
        </div>

        <div class="form-group">
          <label for="note">Ghi chú</label>
          <input type="text" id="note" name="note" placeholder="VD: Học kỳ 1...">
        </div>
      </div>

      <div style="margin-top: 14px;">
        <button type="submit" class="btn btn-primary">Lập hợp đồng</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách hợp đồng (<?= count($contracts) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm mã HĐ, sinh viên, phòng..." value="<?= e($q) ?>">
      <select name="status">
        <option value="">Tất cả trạng thái</option>
        <option value="active" <?= $filterStatus === 'active' ? 'selected' : '' ?>>Đang ở</option>
        <option value="ended" <?= $filterStatus === 'ended' ? 'selected' : '' ?>>Đã trả phòng</option>
      </select>
      <button type="submit" class="btn btn-secondary">Lọc</button>
      <?php if ($q !== '' || $filterStatus !== ''): ?>
        <a href="contracts.php" class="btn btn-secondary">Xóa lọc</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã HĐ</th>
          <th>Sinh viên</th>
          <th>Phòng</th>
          <th>Thời hạn</th>
          <th class="text-right">Giá thuê / tháng</th>
          <th class="text-right">Tiền cọc</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($contracts)): ?>
          <tr><td colspan="8" class="muted">Chưa có hợp đồng phù hợp.</td></tr>
        <?php else: ?>
          <?php foreach ($contracts as $c): ?>
            <tr>
              <td><strong><?= e($c['contract_code']) ?></strong></td>
              <td><?= e($c['full_name']) ?> <span class="muted">(<?= e($c['student_code']) ?>)</span></td>
              <td><?= e($c['room_code']) ?> <span class="muted">(<?= e($c['building']) ?>)</span></td>
              <td><?= e(format_date_vn($c['start_date'])) ?> → <?= e(format_date_vn($c['end_date'])) ?></td>
              <td class="text-right"><?= e(format_vnd((int)$c['monthly_fee'])) ?></td>
              <td class="text-right"><?= e(format_vnd((int)$c['deposit'])) ?></td>
              <td><?= contract_status_badge((string)$c['status']) ?></td>
              <td>
                <?php if ($c['status'] === 'active'): ?>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xác nhận trả phòng cho hợp đồng <?= e($c['contract_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="end">
                    <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Trả phòng</button>
                  </form>
                <?php else: ?>
                  <span class="muted">-</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
