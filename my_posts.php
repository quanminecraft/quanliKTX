<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$pdo = get_db();
$userId = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('my_posts.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'toggle_rented') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $target = (string)($_POST['target_status'] ?? 'rented');
        if (!in_array($target, ['rented', 'available'], true)) {
            $target = 'rented';
        }
        $upd = $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ? AND user_id = ?');
        $upd->execute([$target, $roomId, $userId]);
        set_flash('success', $target === 'rented' ? 'Đã đánh dấu phòng là Đã cho thuê.' : 'Đã mở lại trạng thái Còn phòng.');
        redirect('my_posts.php');
    }

    if ($action === 'delete_room') {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $chk = $pdo->prepare('SELECT COUNT(*) FROM contracts WHERE room_id = ?');
        $chk->execute([$roomId]);
        if ((int)$chk->fetchColumn() > 0) {
            set_flash('error', 'Phòng này đang có hợp đồng KTX liên kết, không thể xóa.');
        } else {
            $del = $pdo->prepare('DELETE FROM rooms WHERE id = ? AND user_id = ?');
            $del->execute([$roomId, $userId]);
            set_flash('success', 'Đã xóa tin đăng phòng.');
        }
        redirect('my_posts.php');
    }

    if ($action === 'toggle_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $hidden = (int)($_POST['is_hidden'] ?? 0) === 1 ? 1 : 0;
        $upd = $pdo->prepare("
            UPDATE comments c
            JOIN rooms r ON r.id = c.room_id
            SET c.is_hidden = ?
            WHERE c.id = ? AND (c.user_id = ? OR r.user_id = ?)
        ");
        $upd->execute([$hidden, $commentId, $userId, $userId]);
        set_flash('success', $hidden ? 'Đã ẩn bình luận.' : 'Đã hiện lại bình luận.');
        redirect('my_posts.php#my-comments');
    }

    if ($action === 'delete_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $del = $pdo->prepare("
            DELETE c FROM comments c
            JOIN rooms r ON r.id = c.room_id
            WHERE c.id = ? AND (c.user_id = ? OR r.user_id = ?)
        ");
        $del->execute([$commentId, $userId, $userId]);
        set_flash('success', 'Đã xóa bình luận.');
        redirect('my_posts.php#my-comments');
    }
}

$roomsStmt = $pdo->prepare("
    SELECT r.*,
           (SELECT COUNT(*) FROM room_images ri WHERE ri.room_id = r.id) AS img_count
    FROM rooms r
    WHERE r.user_id = ?
    ORDER BY r.id DESC
");
$roomsStmt->execute([$userId]);
$myRooms = $roomsStmt->fetchAll();

// Binh luan cua toi hoac tren cac tin dang cua toi
$commentsStmt = $pdo->prepare("
    SELECT c.*, r.title AS room_title, u.full_name AS commenter_name
    FROM comments c
    JOIN rooms r ON r.id = c.room_id
    JOIN users u ON u.id = c.user_id
    WHERE c.user_id = ? OR r.user_id = ?
    ORDER BY c.id DESC
");
$commentsStmt->execute([$userId, $userId]);
$myComments = $commentsStmt->fetchAll();

$pageTitle = 'Quản lý tin đăng của tôi';
$activeNav = '';
require __DIR__ . '/includes/public_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Tin đăng phòng của tôi (<?= count($myRooms) ?>)</h2>
    <a href="post_form.php" class="btn btn-primary btn-sm">+ Đăng tin mới</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã / Tiêu đề</th>
          <th>Loại</th>
          <th class="text-right">Giá / tháng</th>
          <th>Ảnh</th>
          <th>Trạng thái phòng</th>
          <th>Kiểm duyệt</th>
          <th>Lượt xem</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($myRooms)): ?>
          <tr><td colspan="8" class="muted">Bạn chưa đăng tin phòng nào.</td></tr>
        <?php else: ?>
          <?php foreach ($myRooms as $r): ?>
            <tr>
              <td>
                <a href="room_detail.php?id=<?= (int)$r['id'] ?>"><strong><?= e($r['title']) ?></strong></a>
                <div class="muted" style="font-size:12px;"><?= e($r['room_code']) ?> • <?= e($r['address']) ?></div>
              </td>
              <td><?= e($r['room_type']) ?></td>
              <td class="text-right"><?= e(format_vnd((int)$r['price_per_month'])) ?></td>
              <td><?= (int)$r['img_count'] ?> ảnh</td>
              <td><?= room_status_badge((string)$r['status']) ?></td>
              <td>
                <?= approval_status_badge((string)$r['approval_status']) ?>
                <?php if ((int)$r['is_hidden'] === 1): ?>
                  <span class="badge badge-muted">Đang ẩn</span>
                <?php endif; ?>
              </td>
              <td><?= (int)$r['views'] ?></td>
              <td>
                <div class="actions">
                  <a href="post_form.php?id=<?= (int)$r['id'] ?>" class="btn btn-secondary btn-sm">Sửa</a>
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_rented">
                    <input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
                    <?php if ($r['status'] === 'rented'): ?>
                      <input type="hidden" name="target_status" value="available">
                      <button type="submit" class="btn btn-success btn-sm">Mở lại phòng</button>
                    <?php else: ?>
                      <input type="hidden" name="target_status" value="rented">
                      <button type="submit" class="btn btn-warning btn-sm">Đã cho thuê</button>
                    <?php endif; ?>
                  </form>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa tin đăng này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_room">
                    <input type="hidden" name="room_id" value="<?= (int)$r['id'] ?>">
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

<div class="card" id="my-comments">
  <div class="card-header">
    <h2 class="card-title">Quản lý bình luận liên quan (<?= count($myComments) ?>)</h2>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Phòng</th>
          <th>Người bình luận</th>
          <th>Nội dung</th>
          <th>Hiển thị</th>
          <th>Thời gian</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($myComments)): ?>
          <tr><td colspan="6" class="muted">Chưa có bình luận nào.</td></tr>
        <?php else: ?>
          <?php foreach ($myComments as $cm): ?>
            <tr>
              <td><a href="room_detail.php?id=<?= (int)$cm['room_id'] ?>#comments"><?= e($cm['room_title']) ?></a></td>
              <td><?= e($cm['commenter_name']) ?></td>
              <td><?= e($cm['content']) ?></td>
              <td>
                <?php if ((int)$cm['is_hidden'] === 1): ?>
                  <span class="badge badge-muted">Đang ẩn</span>
                <?php else: ?>
                  <span class="badge badge-success">Đang hiện</span>
                <?php endif; ?>
              </td>
              <td><?= e(format_datetime_vn($cm['created_at'])) ?></td>
              <td>
                <div class="actions">
                  <form method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_comment">
                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                    <input type="hidden" name="is_hidden" value="<?= (int)$cm['is_hidden'] === 1 ? 0 : 1 ?>">
                    <button type="submit" class="btn btn-secondary btn-sm"><?= (int)$cm['is_hidden'] === 1 ? 'Hiện' : 'Ẩn' ?></button>
                  </form>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa bình luận này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_comment">
                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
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

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
