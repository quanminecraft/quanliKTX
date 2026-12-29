<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('comments.php');
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle_hidden') {
        $hidden = (int)($_POST['is_hidden'] ?? 0) === 1 ? 1 : 0;
        $pdo->prepare('UPDATE comments SET is_hidden = ? WHERE id = ?')->execute([$hidden, $id]);
        set_flash('success', $hidden ? 'Đã ẩn bình luận.' : 'Đã hiện lại bình luận.');
        redirect('comments.php');
    }

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
        set_flash('success', 'Đã xóa bình luận.');
        redirect('comments.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$filterHidden = (string)($_GET['hidden'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(c.content LIKE ? OR u.full_name LIKE ? OR r.title LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($filterHidden === '0' || $filterHidden === '1') {
    $where[] = 'c.is_hidden = ?';
    $params[] = (int)$filterHidden;
}

$sql = "
    SELECT c.*, u.full_name, u.username, r.title AS room_title
    FROM comments c
    JOIN users u ON u.id = c.user_id
    JOIN rooms r ON r.id = c.room_id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY c.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$comments = $stmt->fetchAll();

$pageTitle = 'Quản lý bình luận';
$activeAdmin = 'comments';
require __DIR__ . '/../includes/admin_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách bình luận (<?= count($comments) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm nội dung, người gửi, phòng..." value="<?= e($q) ?>">
      <select name="hidden">
        <option value="">Tất cả</option>
        <option value="0" <?= $filterHidden === '0' ? 'selected' : '' ?>>Đang hiện</option>
        <option value="1" <?= $filterHidden === '1' ? 'selected' : '' ?>>Đang ẩn</option>
      </select>
      <button type="submit" class="btn btn-secondary">Tìm kiếm</button>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Phòng</th>
          <th>Người gửi</th>
          <th>Nội dung</th>
          <th>Cấp</th>
          <th>Trạng thái</th>
          <th>Thời gian</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($comments)): ?>
          <tr><td colspan="8" class="muted">Không có bình luận nào.</td></tr>
        <?php else: ?>
          <?php foreach ($comments as $cm): ?>
            <tr>
              <td><?= (int)$cm['id'] ?></td>
              <td><a href="../room_detail.php?id=<?= (int)$cm['room_id'] ?>#comments" target="_blank"><?= e($cm['room_title']) ?></a></td>
              <td><strong><?= e($cm['full_name']) ?></strong> <span class="muted">(@<?= e($cm['username']) ?>)</span></td>
              <td><?= e($cm['content']) ?></td>
              <td><?= $cm['parent_id'] ? '<span class="badge badge-muted">Trả lời</span>' : '<span class="badge badge-info">Gốc</span>' ?></td>
              <td><?= (int)$cm['is_hidden'] === 1 ? '<span class="badge badge-danger">Đang ẩn</span>' : '<span class="badge badge-success">Đang hiện</span>' ?></td>
              <td><?= e(format_datetime_vn($cm['created_at'])) ?></td>
              <td>
                <div class="actions">
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_hidden">
                    <input type="hidden" name="id" value="<?= (int)$cm['id'] ?>">
                    <input type="hidden" name="is_hidden" value="<?= (int)$cm['is_hidden'] === 1 ? 0 : 1 ?>">
                    <button type="submit" class="btn btn-warning btn-sm"><?= (int)$cm['is_hidden'] === 1 ? 'Hiện lại' : 'Ẩn' ?></button>
                  </form>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa bình luận này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$cm['id'] ?>">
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
