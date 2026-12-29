<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

// Bo loc tim kiem & sap xep
$q = trim((string)($_GET['q'] ?? ''));
$roomType = trim((string)($_GET['room_type'] ?? ''));
$location = trim((string)($_GET['location'] ?? ''));
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? max(0, (int)$_GET['min_price']) : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? max(0, (int)$_GET['max_price']) : null;
$minArea = isset($_GET['min_area']) && $_GET['min_area'] !== '' ? max(0.0, (float)$_GET['min_area']) : null;
$maxArea = isset($_GET['max_area']) && $_GET['max_area'] !== '' ? max(0.0, (float)$_GET['max_area']) : null;
$selectedAmenities = isset($_GET['amenities']) && is_array($_GET['amenities']) ? array_values(array_intersect($_GET['amenities'], AMENITY_OPTIONS)) : [];
$nearVinh = isset($_GET['near_vinh']) && $_GET['near_vinh'] === '1';
$sort = (string)($_GET['sort'] ?? 'newest');
if (!in_array($sort, ['newest', 'views', 'price_asc', 'price_desc'], true)) {
    $sort = 'newest';
}

$perPage = 6;
$page = max(1, (int)($_GET['page'] ?? 1));

$where = ["r.approval_status = 'approved'", 'r.is_hidden = 0'];
$params = [];

if ($q !== '') {
    $where[] = '(r.title LIKE ? OR r.room_code LIKE ? OR r.description LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($roomType, ROOM_TYPES, true)) {
    $where[] = 'r.room_type = ?';
    $params[] = $roomType;
}
if ($location !== '') {
    $where[] = '(r.province LIKE ? OR r.address LIKE ?)';
    $locLike = '%' . $location . '%';
    array_push($params, $locLike, $locLike);
}
if ($minPrice !== null) {
    $where[] = 'r.price_per_month >= ?';
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $where[] = 'r.price_per_month <= ?';
    $params[] = $maxPrice;
}
if ($minArea !== null) {
    $where[] = 'r.area >= ?';
    $params[] = $minArea;
}
if ($maxArea !== null) {
    $where[] = 'r.area <= ?';
    $params[] = $maxArea;
}
if ($nearVinh) {
    $where[] = 'r.near_vinh_uni = 1';
}
foreach ($selectedAmenities as $am) {
    $where[] = 'r.amenities LIKE ?';
    $params[] = '%' . $am . '%';
}

$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'views' => 'r.views DESC, r.id DESC',
    'price_asc' => 'r.price_per_month ASC, r.id DESC',
    'price_desc' => 'r.price_per_month DESC, r.id DESC',
    default => 'r.created_at DESC, r.id DESC',
};

$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM rooms r WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "
    SELECT r.*, u.full_name AS author_name,
           (SELECT ri.image_path FROM room_images ri WHERE ri.room_id = r.id ORDER BY ri.is_primary DESC, ri.id ASC LIMIT 1) AS cover_image
    FROM rooms r
    JOIN users u ON u.id = r.user_id
    WHERE $whereSql
    ORDER BY $orderSql
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Top 3 tin xem nhieu & gan DH Vinh (hien thi nhanh khi o trang chu mac dinh)
$mostViewed = $pdo->query("
    SELECT r.id, r.title, r.price_per_month, r.views, r.room_type, r.distance_to_vinh_uni
    FROM rooms r
    WHERE r.approval_status = 'approved' AND r.is_hidden = 0
    ORDER BY r.views DESC
    LIMIT 4
")->fetchAll();

$pageTitle = $nearVinh ? 'Phòng gần Đại học Vinh' : 'Trang chủ';
$activeNav = $nearVinh ? 'near_vinh' : 'home';
require __DIR__ . '/includes/public_top.php';
?>

<section class="hero-box">
  <h1>Tìm Phòng Trọ &amp; Ký Túc Xá khu vực Đại học Vinh</h1>
  <p>Lọc nhanh theo giá, địa điểm, tiện ích và khoảng cách tới Trường Đại học Vinh.</p>

  <form method="get" class="search-panel">
    <div class="form-grid">
      <div class="form-group">
        <label for="q">Tên phòng / Từ khóa</label>
        <input type="text" id="q" name="q" placeholder="VD: Bạch Liêu, KTX A101..." value="<?= e($q) ?>">
      </div>
      <div class="form-group">
        <label for="room_type">Loại phòng</label>
        <select id="room_type" name="room_type">
          <option value="">Tất cả loại phòng</option>
          <?php foreach (ROOM_TYPES as $rt): ?>
            <option value="<?= e($rt) ?>" <?= $roomType === $rt ? 'selected' : '' ?>><?= e($rt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="location">Địa điểm (tỉnh, đường, phường)</label>
        <input type="text" id="location" name="location" placeholder="VD: Nghệ An, Bến Thủy, Lê Duẩn" value="<?= e($location) ?>">
      </div>
      <div class="form-group">
        <label for="min_price">Giá từ (VNĐ)</label>
        <input type="number" id="min_price" name="min_price" min="0" step="100000" placeholder="500000" value="<?= $minPrice !== null ? $minPrice : '' ?>">
      </div>
      <div class="form-group">
        <label for="max_price">Đến giá (VNĐ)</label>
        <input type="number" id="max_price" name="max_price" min="0" step="100000" placeholder="3000000" value="<?= $maxPrice !== null ? $maxPrice : '' ?>">
      </div>
      <div class="form-group">
        <label for="min_area">Diện tích từ (m²)</label>
        <input type="number" id="min_area" name="min_area" min="0" step="1" placeholder="15" value="<?= $minArea !== null ? $minArea : '' ?>">
      </div>
      <div class="form-group">
        <label for="max_area">Đến diện tích (m²)</label>
        <input type="number" id="max_area" name="max_area" min="0" step="1" placeholder="40" value="<?= $maxArea !== null ? $maxArea : '' ?>">
      </div>
      <div class="form-group">
        <label for="sort">Sắp xếp</label>
        <select id="sort" name="sort">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Tin mới nhất</option>
          <option value="views" <?= $sort === 'views' ? 'selected' : '' ?>>Xem nhiều nhất</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Giá thấp đến cao</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
        </select>
      </div>
    </div>

    <div class="amenity-checks">
      <strong style="font-size:13px;">Tiện ích:</strong>
      <?php foreach (AMENITY_OPTIONS as $am): ?>
        <label>
          <input type="checkbox" name="amenities[]" value="<?= e($am) ?>" <?= in_array($am, $selectedAmenities, true) ? 'checked' : '' ?>>
          <?= e($am) ?>
        </label>
      <?php endforeach; ?>
      <label style="font-weight: 600;">
        <input type="checkbox" name="near_vinh" value="1" <?= $nearVinh ? 'checked' : '' ?>>
        Gần ĐH Vinh
      </label>
    </div>

    <div style="margin-top: 12px; display:flex; gap:8px;">
      <button type="submit" class="btn btn-primary">Tìm kiếm phòng</button>
      <a href="index.php" class="btn btn-secondary">Đặt lại bộ lọc</a>
    </div>
  </form>
</section>

<div class="tab-bar">
  <div class="tab-group">
    <a href="<?= e(build_query_url('index.php', ['sort' => 'newest', 'near_vinh' => '', 'page' => 1])) ?>" class="tab-btn <?= $sort === 'newest' && !$nearVinh ? 'active' : '' ?>">Tin mới nhất</a>
    <a href="<?= e(build_query_url('index.php', ['sort' => 'views', 'page' => 1])) ?>" class="tab-btn <?= $sort === 'views' ? 'active' : '' ?>">Xem nhiều nhất</a>
    <a href="<?= e(build_query_url('index.php', ['near_vinh' => '1', 'page' => 1])) ?>" class="tab-btn <?= $nearVinh ? 'active' : '' ?>">Gần ĐH Vinh</a>
  </div>
  <div class="muted">Tìm thấy <strong><?= $totalRows ?></strong> tin đăng (Trang <?= $page ?>/<?= $totalPages ?>)</div>
</div>

<?php if (empty($rooms)): ?>
  <div class="card">
    <p class="muted" style="margin:0;">Không tìm thấy phòng phù hợp với tiêu chí lọc. Thử nới rộng khoảng giá hoặc bỏ bớt tiện ích.</p>
  </div>
<?php else: ?>
  <div class="room-grid">
    <?php foreach ($rooms as $room): ?>
      <?php $ams = array_slice(parse_amenities($room['amenities']), 0, 4); ?>
      <article class="room-card">
        <a href="room_detail.php?id=<?= (int)$room['id'] ?>" class="room-thumb">
          <?php if (!empty($room['cover_image']) && file_exists(__DIR__ . '/' . $room['cover_image'])): ?>
            <img src="<?= e($room['cover_image']) ?>" alt="<?= e($room['title']) ?>">
          <?php else: ?>
            <span><?= e($room['room_code']) ?> • <?= e($room['room_type']) ?></span>
          <?php endif; ?>
          <div class="room-thumb-badge">
            <?= room_status_badge((string)$room['status']) ?>
            <?php if ((int)$room['near_vinh_uni'] === 1): ?>
              <span class="badge badge-info">Gần ĐH Vinh<?= $room['distance_to_vinh_uni'] ? ' (' . e($room['distance_to_vinh_uni']) . ')' : '' ?></span>
            <?php endif; ?>
          </div>
        </a>

        <div class="room-body">
          <a href="room_detail.php?id=<?= (int)$room['id'] ?>" class="room-title"><?= e($room['title']) ?></a>
          <div class="room-price"><?= e(format_vnd((int)$room['price_per_month'])) ?> / tháng</div>
          <div class="room-meta">
            <span>Loại: <?= e($room['room_type']) ?></span>
            <span>DT: <?= e((string)$room['area']) ?> m²</span>
            <span>Lượt xem: <?= (int)$room['views'] ?></span>
          </div>
          <div class="muted" style="font-size:12px;">Địa chỉ: <?= e($room['address']) ?></div>
          <?php if (!empty($ams)): ?>
            <div class="chip-list">
              <?php foreach ($ams as $a): ?>
                <span class="chip"><?= e($a) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div style="margin-top:auto; padding-top:8px; display:flex; justify-content:space-between; align-items:center;">
            <span class="muted" style="font-size:12px;"><?= e(format_date_vn($room['created_at'])) ?></span>
            <a href="room_detail.php?id=<?= (int)$room['id'] ?>" class="btn btn-primary btn-sm">Xem chi tiết</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Phân trang">
      <?php if ($page > 1): ?>
        <a class="page-link" href="<?= e(build_query_url('index.php', ['page' => $page - 1])) ?>">← Trước</a>
      <?php endif; ?>
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="<?= e(build_query_url('index.php', ['page' => $p])) ?>"><?= $p ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
        <a class="page-link" href="<?= e(build_query_url('index.php', ['page' => $page + 1])) ?>">Sau →</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
<?php endif; ?>

<?php if (!empty($mostViewed)): ?>
  <section class="card" style="margin-top: 28px;">
    <div class="card-header">
      <h2 class="card-title">Tin xem nhiều nhất</h2>
      <a href="index.php?sort=views" class="btn btn-secondary btn-sm">Xem thêm</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Tiêu đề phòng</th>
            <th>Loại</th>
            <th>Cách ĐH Vinh</th>
            <th class="text-right">Giá / tháng</th>
            <th class="text-right">Lượt xem</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($mostViewed as $mv): ?>
            <tr>
              <td><a href="room_detail.php?id=<?= (int)$mv['id'] ?>"><strong><?= e($mv['title']) ?></strong></a></td>
              <td><?= e($mv['room_type']) ?></td>
              <td><?= e($mv['distance_to_vinh_uni'] ?? '-') ?></td>
              <td class="text-right"><?= e(format_vnd((int)$mv['price_per_month'])) ?></td>
              <td class="text-right"><strong><?= (int)$mv['views'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
