<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$pdo = get_db();
$userId = (int)current_user()['id'];

$editId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$room = null;
$existingImages = [];

if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ? AND (user_id = ? OR ? = 1)');
    $stmt->execute([$editId, $userId, is_admin() ? 1 : 0]);
    $room = $stmt->fetch() ?: null;
    if (!$room) {
        set_flash('error', 'Không tìm thấy tin đăng hoặc bạn không có quyền sửa.');
        redirect('my_posts.php');
    }
    $imgStmt = $pdo->prepare('SELECT * FROM room_images WHERE room_id = ? ORDER BY is_primary DESC, id ASC');
    $imgStmt->execute([$editId]);
    $existingImages = $imgStmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('post_form.php' . ($editId > 0 ? '?id=' . $editId : ''));

    if ((string)($_POST['action'] ?? '') === 'delete_image' && $room) {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM room_images WHERE id = ? AND room_id = ?');
        $del->execute([$imgId, $editId]);
        set_flash('success', 'Đã xóa ảnh khỏi tin đăng.');
        redirect('post_form.php?id=' . $editId);
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $roomCode = strtoupper(trim((string)($_POST['room_code'] ?? '')));
    if ($roomCode === '') {
        $roomCode = 'PT-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }
    $roomType = (string)($_POST['room_type'] ?? 'Phòng trọ');
    if (!in_array($roomType, ROOM_TYPES, true)) {
        $roomType = 'Phòng trọ';
    }
    $genderPolicy = (string)($_POST['gender_policy'] ?? 'Nam/Nữ');
    if (!in_array($genderPolicy, ['Nam', 'Nữ', 'Nam/Nữ'], true)) {
        $genderPolicy = 'Nam/Nữ';
    }
    $building = trim((string)($_POST['building'] ?? 'Khu trọ'));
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

    if ($title === '' || $address === '' || $price <= 0) {
        set_flash('error', 'Vui lòng nhập đầy đủ tiêu đề, địa chỉ và giá thuê lớn hơn 0.');
        redirect('post_form.php' . ($editId > 0 ? '?id=' . $editId : ''));
    }

    try {
        if ($room) {
            $upd = $pdo->prepare("
                UPDATE rooms
                SET room_code = ?, title = ?, room_type = ?, gender_policy = ?, building = ?, floor = ?,
                    area = ?, capacity = ?, price_per_month = ?, province = ?, address = ?,
                    near_vinh_uni = ?, distance_to_vinh_uni = ?, amenities = ?, description = ?
                WHERE id = ?
            ");
            $upd->execute([
                $roomCode, $title, $roomType, $genderPolicy, $building, $floor,
                $area, $capacity, $price, $province, $address,
                $nearVinh, $distance !== '' ? $distance : null, $amenities !== '' ? $amenities : null, $description !== '' ? $description : null,
                $editId,
            ]);
            if (isset($_FILES['images'])) {
                save_room_uploaded_images($pdo, $editId, $_FILES['images']);
            }
            set_flash('success', 'Đã cập nhật tin đăng phòng.');
            redirect('my_posts.php');
        } else {
            $approval = is_admin() ? 'approved' : 'pending';
            $ins = $pdo->prepare("
                INSERT INTO rooms (
                    user_id, room_code, title, room_type, gender_policy, building, floor, area, capacity,
                    price_per_month, province, address, near_vinh_uni, distance_to_vinh_uni, amenities,
                    description, status, approval_status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'available', ?)
            ");
            $ins->execute([
                $userId, $roomCode, $title, $roomType, $genderPolicy, $building, $floor, $area, $capacity,
                $price, $province, $address, $nearVinh, $distance !== '' ? $distance : null,
                $amenities !== '' ? $amenities : null, $description !== '' ? $description : null, $approval,
            ]);
            $newRoomId = (int)$pdo->lastInsertId();
            if (isset($_FILES['images'])) {
                save_room_uploaded_images($pdo, $newRoomId, $_FILES['images']);
            }
            set_flash('success', is_admin() ? 'Đã đăng tin phòng mới (đã duyệt ngay).' : 'Đã gửi tin đăng thành công! Tin sẽ hiển thị sau khi Admin duyệt.');
            redirect('my_posts.php');
        }
    } catch (PDOException $e) {
        set_flash('error', $e->getCode() === '23000' ? "Mã phòng $roomCode đã tồn tại." : 'Lỗi CSDL: ' . $e->getMessage());
        redirect('post_form.php' . ($editId > 0 ? '?id=' . $editId : ''));
    }
}

$selectedAmenities = parse_amenities($room['amenities'] ?? '');
$pageTitle = $room ? 'Chỉnh sửa tin phòng' : 'Đăng tin phòng mới';
$activeNav = '';
require __DIR__ . '/includes/public_top.php';
?>

<div class="card">
  <div class="card-header">
    <h1 class="card-title" style="font-size: 20px;"><?= e($pageTitle) ?></h1>
    <a href="my_posts.php" class="btn btn-secondary btn-sm">← Quay lại Tin của tôi</a>
  </div>

  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($room['id'] ?? 0) ?>">

    <div class="form-grid">
      <div class="form-group" style="grid-column: 1 / -1;">
        <label for="title">Tiêu đề tin đăng *</label>
        <input type="text" id="title" name="title" required placeholder="VD: Phòng trọ khép kín có điều hòa gần cổng phụ ĐH Vinh" value="<?= e($room['title'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="room_code">Mã phòng (để trống sẽ tự sinh)</label>
        <input type="text" id="room_code" name="room_code" placeholder="VD: PT-201" value="<?= e($room['room_code'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="room_type">Loại phòng</label>
        <select id="room_type" name="room_type">
          <?php foreach (ROOM_TYPES as $rt): ?>
            <option value="<?= e($rt) ?>" <?= ($room['room_type'] ?? 'Phòng trọ') === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="gender_policy">Đối tượng</label>
        <select id="gender_policy" name="gender_policy">
          <?php foreach (['Nam/Nữ', 'Nam', 'Nữ'] as $gp): ?>
            <option value="<?= e($gp) ?>" <?= ($room['gender_policy'] ?? 'Nam/Nữ') === $gp ? 'selected' : '' ?>><?= e($gp) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="price_per_month">Giá thuê / tháng (VNĐ) *</label>
        <input type="number" id="price_per_month" name="price_per_month" min="100000" step="50000" required value="<?= (int)($room['price_per_month'] ?? 1500000) ?>">
      </div>
      <div class="form-group">
        <label for="area">Diện tích (m²)</label>
        <input type="number" id="area" name="area" min="5" step="0.5" value="<?= e((string)($room['area'] ?? 20)) ?>">
      </div>
      <div class="form-group">
        <label for="capacity">Sức chứa (người)</label>
        <input type="number" id="capacity" name="capacity" min="1" max="12" value="<?= (int)($room['capacity'] ?? 2) ?>">
      </div>
      <div class="form-group">
        <label for="building">Tòa / Khu trọ</label>
        <input type="text" id="building" name="building" value="<?= e($room['building'] ?? 'Khu trọ ĐH Vinh') ?>">
      </div>
      <div class="form-group">
        <label for="floor">Tầng</label>
        <input type="number" id="floor" name="floor" min="1" value="<?= (int)($room['floor'] ?? 1) ?>">
      </div>
      <div class="form-group">
        <label for="province">Tỉnh / Thành phố *</label>
        <input type="text" id="province" name="province" required value="<?= e($room['province'] ?? 'Nghệ An') ?>">
      </div>
      <div class="form-group" style="grid-column: span 2;">
        <label for="address">Địa chỉ chi tiết (dùng hiển thị bản đồ) *</label>
        <input type="text" id="address" name="address" required placeholder="VD: Ngõ 12 Bạch Liêu, Bến Thủy, TP Vinh, Nghệ An" value="<?= e($room['address'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="distance_to_vinh_uni">Khoảng cách tới ĐH Vinh</label>
        <input type="text" id="distance_to_vinh_uni" name="distance_to_vinh_uni" placeholder="VD: 300m, 1.2km" value="<?= e($room['distance_to_vinh_uni'] ?? '') ?>">
      </div>
    </div>

    <div class="amenity-checks" style="margin-top: 14px;">
      <strong style="font-size:13px;">Tiện ích kèm theo:</strong>
      <?php foreach (AMENITY_OPTIONS as $am): ?>
        <label>
          <input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $selectedAmenities, true) ? 'checked' : '' ?>>
          <?= e($am) ?>
        </label>
      <?php endforeach; ?>
      <label style="font-weight:600;">
        <input type="checkbox" name="near_vinh_uni" value="1" <?= ((int)($room['near_vinh_uni'] ?? 1)) === 1 ? 'checked' : '' ?>>
        Gần trường ĐH Vinh
      </label>
    </div>

    <div class="form-group" style="margin-top: 14px;">
      <label for="description">Mô tả chi tiết</label>
      <textarea id="description" name="description" rows="4" placeholder="Mô tả tình trạng phòng, giá điện nước, an ninh..."><?= e($room['description'] ?? '') ?></textarea>
    </div>

    <div class="form-group" style="margin-top: 14px;">
      <label for="images">Tải nhiều ảnh phòng (chọn nhiều ảnh cùng lúc, xem trước ngay)</label>
      <input type="file" id="images" name="images[]" accept="image/*" multiple onchange="previewImages(this)">
      <div id="previewGrid" class="preview-grid"></div>
    </div>

    <div style="margin-top: 18px;">
      <button type="submit" class="btn btn-primary"><?= $room ? 'Lưu thay đổi' : 'Đăng tin phòng' ?></button>
    </div>
  </form>

  <?php if (!empty($existingImages)): ?>
    <hr style="border:none; border-top:1px solid var(--border); margin: 20px 0;">
    <h3 style="margin: 0 0 10px; font-size:15px;">Ảnh hiện tại (<?= count($existingImages) ?>)</h3>
    <div class="preview-grid">
      <?php foreach ($existingImages as $img): ?>
        <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
          <div class="preview-item">
            <img src="<?= e($img['image_path']) ?>" alt="Ảnh phòng">
          </div>
          <form method="post" class="inline-form" onsubmit="return confirm('Xóa ảnh này?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_image">
            <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Xóa ảnh</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
function previewImages(input) {
  var grid = document.getElementById('previewGrid');
  grid.innerHTML = '';
  if (!input.files) return;
  Array.from(input.files).forEach(function(file) {
    if (!file.type.startsWith('image/')) return;
    var reader = new FileReader();
    reader.onload = function(e) {
      var box = document.createElement('div');
      box.className = 'preview-item';
      var img = document.createElement('img');
      img.src = e.target.result;
      box.appendChild(img);
      grid.appendChild(box);
    };
    reader.readAsDataURL(file);
  });
}
</script>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
