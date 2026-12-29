<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();
$adminId = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('rooms.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $roomCode = strtoupper(trim((string)($_POST['room_code'] ?? '')));
        $title = trim((string)($_POST['title'] ?? ''));
        $roomType = (string)($_POST['room_type'] ?? 'Phòng trọ');
        $genderPolicy = (string)($_POST['gender_policy'] ?? 'Nam/Nữ');
        $building = trim((string)($_POST['building'] ?? 'Khu A'));
        $floor = max(1, (int)($_POST['floor'] ?? 1));
        $area = max(5.0, (float)($_POST['area'] ?? 20));
        $capacity = max(1, (int)($_POST['capacity'] ?? 2));
        $price = max(0, (int)($_POST['price_per_month'] ?? 0));
        $province = trim((string)($_POST['province'] ?? 'Nghệ An'));
        $address = trim((string)($_POST['address'] ?? ''));
        $nearVinh = isset($_POST['near_vinh_uni']) ? 1 : 0;
        $distance = trim((string)($_POST['distance_to_vinh_uni'] ?? ''));
        $amenitiesArr = isset($_POST['amenities']) && is_array($_POST['amenities'])
            ? array_values(array_intersect($_POST['amenities'], AMENITY_OPTIONS))
            : [];
        $amenities = implode(', ', $amenitiesArr);
        $description = trim((string)($_POST['description'] ?? ''));
        $status = (string)($_POST['status'] ?? 'available');
        $approval = (string)($_POST['approval_status'] ?? 'approved');

        if (!in_array($roomType, ROOM_TYPES, true)) $roomType = 'Phòng trọ';
        if (!in_array($genderPolicy, ['Nam', 'Nữ', 'Nam/Nữ'], true)) $genderPolicy = 'Nam/Nữ';
        if (!in_array($status, ['available', 'rented', 'full', 'maintenance'], true)) $status = 'available';
        if (!in_array($approval, ['pending', 'approved', 'rejected'], true)) $approval = 'approved';

        if ($roomCode === '' || $title === '' || $address === '') {
            set_flash('error', 'Vui lòng nhập đầy đủ mã phòng, tiêu đề và địa chỉ.');
            redirect('rooms.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        try {
            if ($id > 0) {
                $upd = $pdo->prepare("
                    UPDATE rooms
                    SET room_code = ?, title = ?, room_type = ?, gender_policy = ?, building = ?, floor = ?,
                        area = ?, capacity = ?, price_per_month = ?, province = ?, address = ?,
                        near_vinh_uni = ?, distance_to_vinh_uni = ?, amenities = ?, description = ?,
                        status = ?, approval_status = ?
                    WHERE id = ?
                ");
                $upd->execute([
                    $roomCode, $title, $roomType, $genderPolicy, $building, $floor,
                    $area, $capacity, $price, $province, $address,
                    $nearVinh, $distance !== '' ? $distance : null, $amenities !== '' ? $amenities : null,
                    $description !== '' ? $description : null, $status, $approval, $id,
                ]);
                if (isset($_FILES['images'])) {
                    save_room_uploaded_images($pdo, $id, $_FILES['images']);
                }
                set_flash('success', "Đã cập nhật tin phòng $roomCode.");
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO rooms (
                        user_id, room_code, title, room_type, gender_policy, building, floor, area, capacity,
                        price_per_month, province, address, near_vinh_uni, distance_to_vinh_uni, amenities,
                        description, status, approval_status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([
                    $adminId, $roomCode, $title, $roomType, $genderPolicy, $building, $floor, $area, $capacity,
                    $price, $province, $address, $nearVinh, $distance !== '' ? $distance : null,
                    $amenities !== '' ? $amenities : null, $description !== '' ? $description : null, $status, $approval,
                ]);
                $newId = (int)$pdo->lastInsertId();
                if (isset($_FILES['images'])) {
                    save_room_uploaded_images($pdo, $newId, $_FILES['images']);
                }
                set_flash('success', "Đã thêm tin phòng mới $roomCode.");
            }
        } catch (PDOException $e) {
            set_flash('error', $e->getCode() === '23000' ? "Mã phòng $roomCode đã tồn tại." : 'Lỗi CSDL: ' . $e->getMessage());
        }
        redirect('rooms.php');
    }

    if ($action === 'approve') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE rooms SET approval_status = 'approved', is_hidden = 0 WHERE id = ?")->execute([$id]);
        set_flash('success', 'Đã duyệt tin đăng phòng.');
        redirect('rooms.php');
    }

    if ($action === 'toggle_hidden') {
        $id = (int)($_POST['id'] ?? 0);
        $hidden = (int)($_POST['is_hidden'] ?? 0) === 1 ? 1 : 0;
        $pdo->prepare('UPDATE rooms SET is_hidden = ? WHERE id = ?')->execute([$hidden, $id]);
        set_flash('success', $hidden ? 'Đã ẩn tin đăng.' : 'Đã hiện lại tin đăng.');
        redirect('rooms.php');
    }

    if ($action === 'update_status') {
        $id = (int)($_POST['id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? 'available');
        if (!in_array($newStatus, ['available', 'rented', 'full', 'maintenance'], true)) {
            $newStatus = 'available';
        }
        $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        set_flash('success', 'Đã cập nhật trạng thái tin đăng.');
        redirect('rooms.php');
    }

    if ($action === 'resolve_report') {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $decision = (string)($_POST['decision'] ?? 'confirmed');
        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($decision === 'confirmed' && $roomId > 0) {
            $pdo->prepare("UPDATE rooms SET status = 'rented' WHERE id = ?")->execute([$roomId]);
            $pdo->prepare("UPDATE rented_reports SET status = 'confirmed' WHERE id = ?")->execute([$reportId]);
            set_flash('success', 'Đã xác nhận báo cáo và chuyển trạng thái phòng sang Đã cho thuê.');
        } else {
            $pdo->prepare("UPDATE rented_reports SET status = 'rejected' WHERE id = ?")->execute([$reportId]);
            set_flash('success', 'Đã từ chối báo cáo đã thuê.');
        }
        redirect('rooms.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $chk = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE room_id = ?');
        $chk->execute([$id]);
        if ((int)$chk->fetchColumn() > 0) {
            set_flash('error', 'Phòng đã có hợp đồng KTX liên kết, không thể xóa (hãy dùng nút Ẩn tin).');
        } else {
            $pdo->prepare('DELETE FROM rooms WHERE id = ?')->execute([$id]);
            set_flash('success', 'Đã xóa tin đăng phòng.');
        }
        redirect('rooms.php');
    }
}

$editRoom = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editRoom = $stmt->fetch() ?: null;
}

$q = trim((string)($_GET['q'] ?? ''));
$filterType = (string)($_GET['room_type'] ?? '');
$filterApproval = (string)($_GET['approval'] ?? '');
$filterHidden = (string)($_GET['hidden'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(r.room_code LIKE ? OR r.title LIKE ? OR r.address LIKE ? OR u.full_name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($filterType, ROOM_TYPES, true)) {
    $where[] = 'r.room_type = ?';
    $params[] = $filterType;
}
if (in_array($filterApproval, ['pending', 'approved', 'rejected'], true)) {
    $where[] = 'r.approval_status = ?';
    $params[] = $filterApproval;
}
if ($filterHidden === '0' || $filterHidden === '1') {
    $where[] = 'r.is_hidden = ?';
    $params[] = (int)$filterHidden;
}

$sql = "
    SELECT r.*, u.full_name AS author_name,
           (SELECT COUNT(*) FROM room_images ri WHERE ri.room_id = r.id) AS img_count
    FROM rooms r
    JOIN users u ON u.id = r.user_id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY r.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Danh sach bao cao da thue dang cho xu ly
$pendingReports = [];
try {
    $pendingReports = $pdo->query("
        SELECT rr.*, r.room_code, r.title AS room_title, u.full_name AS reporter_name
        FROM rented_reports rr
        JOIN rooms r ON r.id = rr.room_id
        JOIN users u ON u.id = rr.user_id
        WHERE rr.status = 'pending'
        ORDER BY rr.id DESC
    ")->fetchAll();
} catch (PDOException $e) {
    $pendingReports = [];
}

$selectedAmenities = parse_amenities($editRoom['amenities'] ?? '');
$pageTitle = 'Quản lý tin đăng phòng';
$activeAdmin = 'rooms';
require __DIR__ . '/../includes/admin_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title"><?= $editRoom ? 'Sửa tin phòng: ' . e($editRoom['room_code']) : 'Thêm tin phòng mới (Admin)' ?></h2>
    <?php if ($editRoom): ?>
      <a href="rooms.php" class="btn btn-secondary btn-sm">Hủy sửa</a>
    <?php endif; ?>
  </div>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editRoom['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group" style="grid-column: span 2;">
        <label for="title">Tiêu đề tin đăng *</label>
        <input type="text" id="title" name="title" required value="<?= e($editRoom['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="room_code">Mã phòng *</label>
        <input type="text" id="room_code" name="room_code" required placeholder="VD: PT-105" value="<?= e($editRoom['room_code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="room_type">Loại phòng</label>
        <select id="room_type" name="room_type">
          <?php foreach (ROOM_TYPES as $rt): ?>
            <option value="<?= e($rt) ?>" <?= ($editRoom['room_type'] ?? 'Phòng trọ') === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="gender_policy">Đối tượng</label>
        <select id="gender_policy" name="gender_policy">
          <?php foreach (['Nam/Nữ', 'Nam', 'Nữ'] as $gp): ?>
            <option value="<?= e($gp) ?>" <?= ($editRoom['gender_policy'] ?? 'Nam/Nữ') === $gp ? 'selected' : '' ?>><?= e($gp) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="price_per_month">Giá thuê / tháng *</label>
        <input type="number" id="price_per_month" name="price_per_month" min="0" step="50000" required value="<?= (int)($editRoom['price_per_month'] ?? 1500000) ?>">
      </div>
      <div class="form-group">
        <label for="area">Diện tích (m²)</label>
        <input type="number" id="area" name="area" min="5" step="0.5" value="<?= e((string)($editRoom['area'] ?? 20)) ?>">
      </div>
      <div class="form-group">
        <label for="capacity">Sức chứa</label>
        <input type="number" id="capacity" name="capacity" min="1" value="<?= (int)($editRoom['capacity'] ?? 2) ?>">
      </div>
      <div class="form-group">
        <label for="province">Tỉnh / TP</label>
        <input type="text" id="province" name="province" value="<?= e($editRoom['province'] ?? 'Nghệ An') ?>">
      </div>
      <div class="form-group" style="grid-column: span 2;">
        <label for="address">Địa chỉ chi tiết *</label>
        <input type="text" id="address" name="address" required value="<?= e($editRoom['address'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="distance_to_vinh_uni">Cách ĐH Vinh</label>
        <input type="text" id="distance_to_vinh_uni" name="distance_to_vinh_uni" value="<?= e($editRoom['distance_to_vinh_uni'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="status">Trạng thái phòng</label>
        <select id="status" name="status">
          <option value="available" <?= ($editRoom['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>Còn phòng</option>
          <option value="rented" <?= ($editRoom['status'] ?? '') === 'rented' ? 'selected' : '' ?>>Đã cho thuê</option>
          <option value="full" <?= ($editRoom['status'] ?? '') === 'full' ? 'selected' : '' ?>>Đã đầy</option>
          <option value="maintenance" <?= ($editRoom['status'] ?? '') === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
        </select>
      </div>
      <div class="form-group">
        <label for="approval_status">Kiểm duyệt</label>
        <select id="approval_status" name="approval_status">
          <option value="approved" <?= ($editRoom['approval_status'] ?? 'approved') === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
          <option value="pending" <?= ($editRoom['approval_status'] ?? '') === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
          <option value="rejected" <?= ($editRoom['approval_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
        </select>
      </div>
      <div class="form-group">
        <label for="images">Thêm nhiều ảnh</label>
        <input type="file" id="images" name="images[]" accept="image/*" multiple>
      </div>
    </div>

    <div class="amenity-checks" style="margin-top: 12px;">
      <strong style="font-size:13px;">Tiện ích:</strong>
      <?php foreach (AMENITY_OPTIONS as $am): ?>
        <label>
          <input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $selectedAmenities, true) ? 'checked' : '' ?>>
          <?= e($am) ?>
        </label>
      <?php endforeach; ?>
      <label style="font-weight:600;">
        <input type="checkbox" name="near_vinh_uni" value="1" <?= ((int)($editRoom['near_vinh_uni'] ?? 1)) === 1 ? 'checked' : '' ?>>
        Gần ĐH Vinh
      </label>
    </div>

    <div class="form-group" style="margin-top: 12px;">
      <label for="description">Mô tả</label>
      <textarea id="description" name="description" rows="2"><?= e($editRoom['description'] ?? '') ?></textarea>
    </div>

    <div style="margin-top: 14px;">
      <button type="submit" class="btn btn-primary"><?= $editRoom ? 'Lưu thay đổi' : 'Thêm tin phòng' ?></button>
    </div>
  </form>
</div>

<?php if (!empty($pendingReports)): ?>
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Báo cáo phòng đã thuê từ người dùng (<?= count($pendingReports) ?> chờ xử lý)</h2>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Phòng</th>
          <th>Người báo cáo</th>
          <th>Ghi chú</th>
          <th>Thời gian</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pendingReports as $rep): ?>
          <tr>
            <td><strong><?= e($rep['room_code']) ?></strong> - <?= e($rep['room_title']) ?></td>
            <td><?= e($rep['reporter_name']) ?></td>
            <td><?= e($rep['note'] ?? '-') ?></td>
            <td><?= e(format_datetime_vn($rep['created_at'])) ?></td>
            <td>
              <div class="actions">
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="resolve_report">
                  <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                  <input type="hidden" name="room_id" value="<?= (int)$rep['room_id'] ?>">
                  <input type="hidden" name="decision" value="confirmed">
                  <button type="submit" class="btn btn-success btn-sm">Xác nhận đã thuê</button>
                </form>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="resolve_report">
                  <input type="hidden" name="report_id" value="<?= (int)$rep['id'] ?>">
                  <input type="hidden" name="room_id" value="<?= (int)$rep['room_id'] ?>">
                  <input type="hidden" name="decision" value="rejected">
                  <button type="submit" class="btn btn-secondary btn-sm">Bỏ qua</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách tin đăng (<?= count($rooms) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm mã, tiêu đề, địa chỉ..." value="<?= e($q) ?>">
      <select name="room_type">
        <option value="">Tất cả loại</option>
        <?php foreach (ROOM_TYPES as $rt): ?>
          <option value="<?= e($rt) ?>" <?= $filterType === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="approval">
        <option value="">Tất cả kiểm duyệt</option>
        <option value="pending" <?= $filterApproval === 'pending' ? 'selected' : '' ?>>Chờ duyệt</option>
        <option value="approved" <?= $filterApproval === 'approved' ? 'selected' : '' ?>>Đã duyệt</option>
        <option value="rejected" <?= $filterApproval === 'rejected' ? 'selected' : '' ?>>Từ chối</option>
      </select>
      <select name="hidden">
        <option value="">Tất cả hiển thị</option>
        <option value="0" <?= $filterHidden === '0' ? 'selected' : '' ?>>Đang hiện</option>
        <option value="1" <?= $filterHidden === '1' ? 'selected' : '' ?>>Đang ẩn</option>
      </select>
      <button type="submit" class="btn btn-secondary">Lọc</button>
      <a href="rooms.php" class="btn btn-secondary">Xóa lọc</a>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã / Tiêu đề</th>
          <th>Người đăng</th>
          <th class="text-right">Giá / tháng</th>
          <th>Trạng thái</th>
          <th>Kiểm duyệt / Hiển thị</th>
          <th>Lượt xem</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rooms)): ?>
          <tr><td colspan="7" class="muted">Không tìm thấy tin đăng phù hợp.</td></tr>
        <?php else: ?>
          <?php foreach ($rooms as $r): ?>
            <tr>
              <td>
                <a href="../room_detail.php?id=<?= (int)$r['id'] ?>" target="_blank"><strong><?= e($r['title']) ?></strong></a>
                <div class="muted" style="font-size:12px;"><?= e($r['room_code']) ?> • <?= e($r['room_type']) ?> • <?= (int)$r['img_count'] ?> ảnh</div>
              </td>
              <td><?= e($r['author_name']) ?></td>
              <td class="text-right"><?= e(format_vnd((int)$r['price_per_month'])) ?></td>
              <td>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                  <select name="status" onchange="this.form.submit()" style="padding:4px 6px; font-size:12px; width:auto;">
                    <option value="available" <?= $r['status'] === 'available' ? 'selected' : '' ?>>Còn phòng</option>
                    <option value="rented" <?= $r['status'] === 'rented' ? 'selected' : '' ?>>Đã cho thuê</option>
                    <option value="full" <?= $r['status'] === 'full' ? 'selected' : '' ?>>Đã đầy</option>
                    <option value="maintenance" <?= $r['status'] === 'maintenance' ? 'selected' : '' ?>>Bảo trì</option>
                  </select>
                </form>
              </td>
              <td>
                <?= approval_status_badge((string)$r['approval_status']) ?>
                <?php if ((int)$r['is_hidden'] === 1): ?>
                  <span class="badge badge-muted">Đang ẩn</span>
                <?php endif; ?>
              </td>
              <td><?= (int)$r['views'] ?></td>
              <td>
                <div class="actions">
                  <?php if ($r['approval_status'] !== 'approved'): ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="approve">
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <button type="submit" class="btn btn-success btn-sm">Duyệt</button>
                    </form>
                  <?php endif; ?>

                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_hidden">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="is_hidden" value="<?= (int)$r['is_hidden'] === 1 ? 0 : 1 ?>">
                    <button type="submit" class="btn btn-warning btn-sm"><?= (int)$r['is_hidden'] === 1 ? 'Hiện lại' : 'Ẩn tin' ?></button>
                  </form>

                  <a href="rooms.php?edit=<?= (int)$r['id'] ?>" class="btn btn-secondary btn-sm">Sửa</a>

                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa tin phòng <?= e($r['room_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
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

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
