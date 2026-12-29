<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();

$year = (int)($_GET['year'] ?? date('Y'));
if ($year < 2020 || $year > 2100) {
    $year = (int)date('Y');
}

$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalRooms = (int)$pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$pendingRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE approval_status = 'pending'")->fetchColumn();
$rentedRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status IN ('rented', 'full')")->fetchColumn();
$newContacts = (int)$pdo->query("SELECT COUNT(*) FROM contacts WHERE status = 'new'")->fetchColumn();
$totalViews = (int)$pdo->query('SELECT COALESCE(SUM(views), 0) FROM rooms')->fetchColumn();

// Thong ke so tin dang theo tung thang trong nam
$monthCounts = array_fill(1, 12, 0);
$mStmt = $pdo->prepare('SELECT MONTH(created_at) AS m, COUNT(*) AS cnt FROM rooms WHERE YEAR(created_at) = ? GROUP BY MONTH(created_at)');
$mStmt->execute([$year]);
foreach ($mStmt->fetchAll() as $row) {
    $m = (int)$row['m'];
    if ($m >= 1 && $m <= 12) {
        $monthCounts[$m] = (int)$row['cnt'];
    }
}
$yearTotal = array_sum($monthCounts);

// Thong ke chi tiet theo loai phong
$byType = $pdo->query("
    SELECT room_type,
           COUNT(*) AS total_posts,
           SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_cnt,
           SUM(CASE WHEN status IN ('rented', 'full') THEN 1 ELSE 0 END) AS rented_cnt,
           ROUND(AVG(price_per_month)) AS avg_price,
           COALESCE(SUM(views), 0) AS total_views
    FROM rooms
    GROUP BY room_type
    ORDER BY total_posts DESC
")->fetchAll();

$typeLabels = array_map(static fn(array $r): string => (string)$r['room_type'], $byType);
$typeValues = array_map(static fn(array $r): int => (int)$r['total_posts'], $byType);

$pendingList = $pdo->query("
    SELECT r.id, r.room_code, r.title, r.price_per_month, r.created_at, u.full_name AS author_name
    FROM rooms r
    JOIN users u ON u.id = r.user_id
    WHERE r.approval_status = 'pending'
    ORDER BY r.id DESC
    LIMIT 6
")->fetchAll();

$recentContacts = $pdo->query("
    SELECT id, full_name, subject, status, created_at
    FROM contacts
    ORDER BY id DESC
    LIMIT 6
")->fetchAll();

$pageTitle = 'Tổng quan & Thống kê';
$activeAdmin = 'dashboard';
require __DIR__ . '/../includes/admin_top.php';
?>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Tổng tài khoản</div>
    <div class="stat-value"><?= $totalUsers ?></div>
    <div class="stat-sub"><a href="users.php">Quản lý tài khoản →</a></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tổng tin đăng phòng</div>
    <div class="stat-value"><?= $totalRooms ?></div>
    <div class="stat-sub">Chờ duyệt: <strong><?= $pendingRooms ?></strong> • Đã thuê/đầy: <strong><?= $rentedRooms ?></strong></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tổng lượt xem</div>
    <div class="stat-value"><?= number_format($totalViews, 0, ',', '.') ?></div>
    <div class="stat-sub">Trên toàn bộ tin đăng</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Liên hệ mới</div>
    <div class="stat-value"><?= $newContacts ?></div>
    <div class="stat-sub"><a href="contacts.php">Xử lý liên hệ →</a></div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Biểu đồ tin đăng theo tháng năm <?= $year ?> (<?= $yearTotal ?> tin)</h2>
      <form method="get" class="filter-bar">
        <select name="year" onchange="this.form.submit()">
          <?php for ($y = (int)date('Y') + 1; $y >= 2024; $y--): ?>
            <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>>Năm <?= $y ?></option>
          <?php endfor; ?>
        </select>
      </form>
    </div>
    <div style="height: 250px;">
      <canvas id="monthlyChart"></canvas>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Cơ cấu tin đăng theo loại phòng</h2>
    </div>
    <div style="height: 250px;">
      <canvas id="typeChart"></canvas>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Thống kê chi tiết theo loại phòng</h2>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Loại phòng</th>
          <th class="text-right">Tổng số tin</th>
          <th class="text-right">Còn phòng</th>
          <th class="text-right">Đã thuê / Đầy</th>
          <th class="text-right">Giá trung bình / tháng</th>
          <th class="text-right">Tổng lượt xem</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($byType)): ?>
          <tr><td colspan="6" class="muted">Chưa có dữ liệu phòng.</td></tr>
        <?php else: ?>
          <?php foreach ($byType as $row): ?>
            <tr>
              <td><strong><?= e($row['room_type']) ?></strong></td>
              <td class="text-right"><?= (int)$row['total_posts'] ?></td>
              <td class="text-right"><?= (int)$row['available_cnt'] ?></td>
              <td class="text-right"><?= (int)$row['rented_cnt'] ?></td>
              <td class="text-right"><?= e(format_vnd((int)$row['avg_price'])) ?></td>
              <td class="text-right"><?= number_format((int)$row['total_views'], 0, ',', '.') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Tin đang chờ duyệt</h2>
      <a href="rooms.php?approval=pending" class="btn btn-secondary btn-sm">Xem tất cả</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Phòng</th>
            <th>Người đăng</th>
            <th class="text-right">Giá</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pendingList)): ?>
            <tr><td colspan="3" class="muted">Không có tin chờ duyệt.</td></tr>
          <?php else: ?>
            <?php foreach ($pendingList as $p): ?>
              <tr>
                <td><a href="rooms.php?edit=<?= (int)$p['id'] ?>"><strong><?= e($p['title']) ?></strong></a></td>
                <td><?= e($p['author_name']) ?></td>
                <td class="text-right"><?= e(format_vnd((int)$p['price_per_month'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h2 class="card-title">Liên hệ gần đây</h2>
      <a href="contacts.php" class="btn btn-secondary btn-sm">Xem tất cả</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Người gửi</th>
            <th>Tiêu đề</th>
            <th>Trạng thái</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentContacts)): ?>
            <tr><td colspan="3" class="muted">Chưa có liên hệ nào.</td></tr>
          <?php else: ?>
            <?php foreach ($recentContacts as $ct): ?>
              <tr>
                <td><strong><?= e($ct['full_name']) ?></strong></td>
                <td><?= e($ct['subject']) ?></td>
                <td><?= contact_status_badge((string)$ct['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (typeof Chart === 'undefined') return;

  new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
      labels: ['T1','T2','T3','T4','T5','T6','T7','T8','T9','T10','T11','T12'],
      datasets: [{
        label: 'Số tin đăng',
        data: <?= json_encode(array_values($monthCounts)) ?>,
        backgroundColor: '#374151',
        borderRadius: 4
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
  });

  new Chart(document.getElementById('typeChart'), {
    type: 'doughnut',
    data: {
      labels: <?= json_encode($typeLabels, JSON_UNESCAPED_UNICODE) ?>,
      datasets: [{
        data: <?= json_encode($typeValues) ?>,
        backgroundColor: ['#1f2937', '#4b5563', '#9ca3af', '#d1d5db']
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { position: 'bottom' } }
    }
  });
})();
</script>

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
