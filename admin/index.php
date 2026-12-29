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
$totalComments = (int)$pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();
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
$maxMonth = max(1, max($monthCounts));
$yearTotal = array_sum($monthCounts);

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
    <div class="stat-sub">Chờ duyệt: <strong><?= $pendingRooms ?></strong> tin</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Tổng lượt xem</div>
    <div class="stat-value"><?= number_format($totalViews, 0, ',', '.') ?></div>
    <div class="stat-sub">Trên tất cả tin đăng</div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Bình luận</div>
    <div class="stat-value"><?= $totalComments ?></div>
    <div class="stat-sub"><a href="comments.php">Quản lý bình luận →</a></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Liên hệ mới</div>
    <div class="stat-value"><?= $newContacts ?></div>
    <div class="stat-sub"><a href="contacts.php">Xử lý liên hệ →</a></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Thống kê số tin đăng theo tháng trong năm <?= $year ?> (Tổng: <?= $yearTotal ?> tin)</h2>
    <form method="get" class="filter-bar">
      <select name="year" onchange="this.form.submit()">
        <?php for ($y = (int)date('Y') + 1; $y >= 2024; $y--): ?>
          <option value="<?= $y ?>" <?= $year === $y ? 'selected' : '' ?>>Năm <?= $y ?></option>
        <?php endfor; ?>
      </select>
    </form>
  </div>

  <div class="bar-chart">
    <?php for ($m = 1; $m <= 12; $m++): ?>
      <?php $pct = (int)round(($monthCounts[$m] / $maxMonth) * 100); ?>
      <div class="bar-col" title="Tháng <?= $m ?>: <?= $monthCounts[$m] ?> tin">
        <div class="bar-val"><?= $monthCounts[$m] ?></div>
        <div class="bar-fill" style="height: <?= max(4, $pct) ?>%;"></div>
        <div class="bar-lbl">T<?= $m ?></div>
      </div>
    <?php endfor; ?>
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

<?php require __DIR__ . '/../includes/admin_bottom.php'; ?>
