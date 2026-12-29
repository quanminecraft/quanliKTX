<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('contacts.php');
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'mark_processed') {
        $pdo->prepare("UPDATE contacts SET status = 'processed' WHERE id = ?")->execute([$id]);
        set_flash('success', 'Đã đánh dấu liên hệ là Đã xử lý.');
        redirect('contacts.php');
    }

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM contacts WHERE id = ?')->execute([$id]);
        set_flash('success', 'Đã xóa liên hệ.');
        redirect('contacts.php');
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$filterStatus = (string)($_GET['status'] ?? '');
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if (in_array($filterStatus, ['new', 'processed'], true)) {
    $where[] = 'status = ?';
    $params[] = $filterStatus;
}

$sql = 'SELECT * FROM contacts';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY status ASC, id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$contacts = $stmt->fetchAll();

$pageTitle = 'Quản lý liên hệ';
$activeAdmin = 'contacts';
require __DIR__ . '/../includes/admin_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách liên hệ (<?= count($contacts) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="text" name="q" placeholder="Tìm tên, email, tiêu đề..." value="<?= e($q) ?>">
      <select name="status">
        <option value="">Tất cả trạng thái</option>
        <option value="new" <?= $filterStatus === 'new' ? 'selected' : '' ?>>Mới</option>
        <option value="processed" <?= $filterStatus === 'processed' ? 'selected' : '' ?>>Đã xử lý</option>
      </select>
      <button type="submit" class="btn btn-secondary">Tìm kiếm</button>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Người gửi</th>
          <th>Tiêu đề &amp; Nội dung</th>
          <th>Thời gian</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($contacts)): ?>
          <tr><td colspan="6" class="muted">Không có liên hệ nào.</td></tr>
        <?php else: ?>
          <?php foreach ($contacts as $ct): ?>
            <tr>
              <td><?= (int)$ct['id'] ?></td>
              <td>
                <strong><?= e($ct['full_name']) ?></strong>
                <div class="muted" style="font-size:12px;"><?= e($ct['email']) ?></div>
                <div class="muted" style="font-size:12px;"><?= e($ct['phone'] ?: '-') ?></div>
              </td>
              <td>
                <strong><?= e($ct['subject']) ?></strong>
                <div style="white-space:pre-line; margin-top:4px;"><?= e($ct['message']) ?></div>
              </td>
              <td><?= e(format_datetime_vn($ct['created_at'])) ?></td>
              <td><?= contact_status_badge((string)$ct['status']) ?></td>
              <td>
                <div class="actions">
                  <?php if ($ct['status'] !== 'processed'): ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_processed">
                      <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>">
                      <button type="submit" class="btn btn-success btn-sm">Đã xử lý</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa liên hệ này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$ct['id'] ?>">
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
