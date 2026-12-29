<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();
$id = (int)($_GET['id'] ?? 0);
$user = current_user();

$stmt = $pdo->prepare("
    SELECT r.*, u.full_name AS author_name, u.phone AS author_phone, u.email AS author_email
    FROM rooms r
    JOIN users u ON u.id = r.user_id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    set_flash('error', 'Không tìm thấy tin phòng yêu cầu.');
    redirect('index.php');
}

// Chi cho phep xem tin chua duyet/bi an neu la admin hoac chu bai dang
$canPreviewHidden = is_admin() || ($user && (int)$user['id'] === (int)$room['user_id']);
if (($room['approval_status'] !== 'approved' || (int)$room['is_hidden'] === 1) && !$canPreviewHidden) {
    set_flash('error', 'Tin phòng này hiện không hiển thị công khai.');
    redirect('index.php');
}

// Xu ly binh luan 2 cap (them / tra loi / sua / xoa)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('room_detail.php?id=' . $id);
    if (!$user) {
        set_flash('error', 'Vui lòng đăng nhập để bình luận.');
        redirect('login.php');
    }

    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add_comment') {
        $content = trim((string)($_POST['content'] ?? ''));
        $parentId = isset($_POST['parent_id']) && $_POST['parent_id'] !== '' ? (int)$_POST['parent_id'] : null;

        if ($content === '') {
            set_flash('error', 'Nội dung bình luận không được để trống.');
            redirect('room_detail.php?id=' . $id . '#comments');
        }

        // Ep toi da 2 cap: neu parentId la binh luan con thi quy ve cha cap 1
        if ($parentId !== null) {
            $pStmt = $pdo->prepare('SELECT id, parent_id FROM comments WHERE id = ? AND room_id = ?');
            $pStmt->execute([$parentId, $id]);
            $parent = $pStmt->fetch();
            if (!$parent) {
                $parentId = null;
            } elseif ($parent['parent_id'] !== null) {
                $parentId = (int)$parent['parent_id'];
            }
        }

        $ins = $pdo->prepare('INSERT INTO comments (room_id, user_id, parent_id, content) VALUES (?, ?, ?, ?)');
        $ins->execute([$id, (int)$user['id'], $parentId, $content]);
        set_flash('success', $parentId ? 'Đã gửi phản hồi bình luận.' : 'Đã đăng bình luận.');
        redirect('room_detail.php?id=' . $id . '#comments');
    }

    if ($action === 'edit_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $content = trim((string)($_POST['content'] ?? ''));
        if ($content === '') {
            set_flash('error', 'Nội dung bình luận không được để trống.');
            redirect('room_detail.php?id=' . $id . '#comments');
        }
        $upd = $pdo->prepare('UPDATE comments SET content = ? WHERE id = ? AND room_id = ? AND (user_id = ? OR ? = 1)');
        $upd->execute([$content, $commentId, $id, (int)$user['id'], is_admin() ? 1 : 0]);
        set_flash('success', 'Đã cập nhật bình luận.');
        redirect('room_detail.php?id=' . $id . '#comments');
    }

    if ($action === 'report_rented') {
        $note = trim((string)($_POST['report_note'] ?? ''));
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS rented_reports (
              id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
              room_id INT UNSIGNED NOT NULL,
              user_id INT UNSIGNED NOT NULL,
              note VARCHAR(255) DEFAULT NULL,
              status ENUM('pending','confirmed','rejected') NOT NULL DEFAULT 'pending',
              created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        $ins = $pdo->prepare('INSERT INTO rented_reports (room_id, user_id, note) VALUES (?, ?, ?)');
        $ins->execute([$id, (int)$user['id'], $note !== '' ? $note : 'Người dùng báo cáo phòng này đã được cho thuê.']);
        set_flash('success', 'Đã gửi báo cáo phòng đã thuê tới quản trị viên.');
        redirect('room_detail.php?id=' . $id);
    }

    if ($action === 'delete_comment') {
        $commentId = (int)($_POST['comment_id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM comments WHERE id = ? AND room_id = ? AND (user_id = ? OR ? = 1)');
        $del->execute([$commentId, $id, (int)$user['id'], is_admin() ? 1 : 0]);
        set_flash('success', 'Đã xóa bình luận.');
        redirect('room_detail.php?id=' . $id . '#comments');
    }
}

// Tang luot xem moi lan truy cap GET
$pdo->prepare('UPDATE rooms SET views = views + 1 WHERE id = ?')->execute([$id]);
$room['views'] = (int)$room['views'] + 1;

// Danh sach anh cua phong
$imgStmt = $pdo->prepare('SELECT * FROM room_images WHERE room_id = ? ORDER BY is_primary DESC, id ASC');
$imgStmt->execute([$id]);
$images = $imgStmt->fetchAll();

// Danh sach binh luan hien thi (2 cap)
$cStmt = $pdo->prepare("
    SELECT c.*, u.full_name, u.username, u.role
    FROM comments c
    JOIN users u ON u.id = c.user_id
    WHERE c.room_id = ? AND c.is_hidden = 0
    ORDER BY c.created_at ASC, c.id ASC
");
$cStmt->execute([$id]);
$allComments = $cStmt->fetchAll();

$topComments = [];
$repliesByParent = [];
foreach ($allComments as $cm) {
    if ($cm['parent_id'] === null) {
        $topComments[] = $cm;
    } else {
        $repliesByParent[(int)$cm['parent_id']][] = $cm;
    }
}

$amenities = parse_amenities($room['amenities']);
$mapQuery = urlencode((string)$room['address']);

$pageTitle = (string)$room['title'];
$activeNav = 'home';
require __DIR__ . '/includes/public_top.php';
?>

<div style="margin-bottom: 14px;">
  <a href="index.php" class="btn btn-secondary btn-sm">← Quay lại danh sách phòng</a>
</div>

<div class="detail-grid">
  <div>
    <div class="card">
      <div class="gallery-main" id="galleryMain">
        <?php if (!empty($images) && file_exists(__DIR__ . '/' . $images[0]['image_path'])): ?>
          <img src="<?= e($images[0]['image_path']) ?>" alt="<?= e($room['title']) ?>" id="mainPhoto">
        <?php else: ?>
          <span><?= e($room['room_code']) ?> • <?= e($room['room_type']) ?> (Chưa có ảnh tải lên)</span>
        <?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($images as $idx => $img): ?>
            <?php if (file_exists(__DIR__ . '/' . $img['image_path'])): ?>
              <img src="<?= e($img['image_path']) ?>" alt="Ảnh <?= $idx + 1 ?>" class="<?= $idx === 0 ? 'active' : '' ?>" onclick="document.getElementById('mainPhoto').src=this.src; document.querySelectorAll('.gallery-thumbs img').forEach(i=>i.classList.remove('active')); this.classList.add('active');">
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div style="margin-top: 18px;">
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:8px;">
          <?= room_status_badge((string)$room['status']) ?>
          <span class="badge badge-info"><?= e($room['room_type']) ?></span>
          <?php if ((int)$room['near_vinh_uni'] === 1): ?>
            <span class="badge badge-success">Gần ĐH Vinh <?= $room['distance_to_vinh_uni'] ? '(' . e($room['distance_to_vinh_uni']) . ')' : '' ?></span>
          <?php endif; ?>
        </div>
        <h1 style="margin: 0 0 8px; font-size: 22px;"><?= e($room['title']) ?></h1>
        <div class="room-price" style="font-size: 22px; margin-bottom: 10px;"><?= e(format_vnd((int)$room['price_per_month'])) ?> / tháng</div>
        <div class="room-meta" style="margin-bottom: 14px;">
          <span>Mã phòng: <strong><?= e($room['room_code']) ?></strong></span>
          <span>Diện tích: <strong><?= e((string)$room['area']) ?> m²</strong></span>
          <span>Sức chứa: <strong><?= (int)$room['capacity'] ?> người</strong></span>
          <span>Đối tượng: <strong><?= e($room['gender_policy']) ?></strong></span>
          <span>Lượt xem: <strong><?= (int)$room['views'] ?></strong></span>
        </div>

        <p><strong>Địa chỉ:</strong> <?= e($room['address']) ?> (<?= e($room['province']) ?>)</p>

        <?php if (!empty($amenities)): ?>
          <div style="margin: 12px 0;">
            <strong>Tiện ích kèm theo:</strong>
            <div class="chip-list" style="margin-top: 6px;">
              <?php foreach ($amenities as $am): ?>
                <span class="chip"><?= e($am) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div style="margin-top: 14px;">
          <strong>Mô tả chi tiết:</strong>
          <p style="white-space: pre-line; margin-top: 6px;"><?= e($room['description'] ?? 'Chưa có mô tả chi tiết.') ?></p>
        </div>
      </div>
    </div>

    <div class="card">
      <h2 class="card-title" style="margin-bottom: 12px;">Bản đồ theo địa chỉ</h2>
      <iframe
        class="map-frame"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        src="https://maps.google.com/maps?q=<?= $mapQuery ?>&output=embed">
      </iframe>
    </div>

    <div class="card" id="comments">
      <h2 class="card-title" style="margin-bottom: 14px;">Bình luận &amp; Hỏi đáp (<?= count($allComments) ?>)</h2>

      <?php if ($user): ?>
        <form method="post" style="margin-bottom: 18px;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_comment">
          <div class="form-group">
            <label for="comment_content">Viết bình luận của bạn</label>
            <textarea id="comment_content" name="content" rows="3" placeholder="Đặt câu hỏi về giá điện nước, giờ giấc, cọc phòng..." required></textarea>
          </div>
          <div style="margin-top: 8px;">
            <button type="submit" class="btn btn-primary btn-sm">Gửi bình luận</button>
          </div>
        </form>
      <?php else: ?>
        <p class="muted">Vui lòng <a href="login.php">đăng nhập</a> để gửi bình luận hoặc trả lời.</p>
      <?php endif; ?>

      <?php if (empty($topComments)): ?>
        <p class="muted">Chưa có bình luận nào cho phòng này.</p>
      <?php else: ?>
        <?php foreach ($topComments as $cm): ?>
          <?php $canManage = $user && ((int)$user['id'] === (int)$cm['user_id'] || is_admin()); ?>
          <div class="comment-item">
            <div class="comment-head">
              <div>
                <strong><?= e($cm['full_name']) ?></strong>
                <?php if ($cm['role'] === 'admin'): ?><span class="badge badge-info">Admin</span><?php endif; ?>
                <span class="muted" style="font-size:12px;">• <?= e(format_datetime_vn($cm['created_at'])) ?></span>
              </div>
              <div class="actions">
                <?php if ($user): ?>
                  <button type="button" class="btn btn-secondary btn-sm" onclick="toggleBox('reply-<?= (int)$cm['id'] ?>')">Trả lời</button>
                <?php endif; ?>
                <?php if ($canManage): ?>
                  <button type="button" class="btn btn-secondary btn-sm" onclick="toggleBox('edit-<?= (int)$cm['id'] ?>')">Sửa</button>
                  <form method="post" class="inline-form" onsubmit="return confirm('Xóa bình luận này?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_comment">
                    <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
            <div style="white-space: pre-line;"><?= e($cm['content']) ?></div>

            <?php if ($canManage): ?>
              <form method="post" id="edit-<?= (int)$cm['id'] ?>" style="display:none; margin-top:8px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit_comment">
                <input type="hidden" name="comment_id" value="<?= (int)$cm['id'] ?>">
                <textarea name="content" rows="2" required><?= e($cm['content']) ?></textarea>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:6px;">Lưu sửa</button>
              </form>
            <?php endif; ?>

            <?php if ($user): ?>
              <form method="post" id="reply-<?= (int)$cm['id'] ?>" style="display:none; margin-top:8px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="parent_id" value="<?= (int)$cm['id'] ?>">
                <textarea name="content" rows="2" placeholder="Nhập câu trả lời..." required></textarea>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:6px;">Gửi trả lời</button>
              </form>
            <?php endif; ?>

            <?php foreach ($repliesByParent[(int)$cm['id']] ?? [] as $rep): ?>
              <?php $canManageRep = $user && ((int)$user['id'] === (int)$rep['user_id'] || is_admin()); ?>
              <div class="comment-item comment-reply">
                <div class="comment-head">
                  <div>
                    <strong><?= e($rep['full_name']) ?></strong>
                    <?php if ($rep['role'] === 'admin'): ?><span class="badge badge-info">Admin</span><?php endif; ?>
                    <span class="muted" style="font-size:12px;">• <?= e(format_datetime_vn($rep['created_at'])) ?></span>
                  </div>
                  <?php if ($canManageRep): ?>
                    <div class="actions">
                      <button type="button" class="btn btn-secondary btn-sm" onclick="toggleBox('edit-<?= (int)$rep['id'] ?>')">Sửa</button>
                      <form method="post" class="inline-form" onsubmit="return confirm('Xóa phản hồi này?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_comment">
                        <input type="hidden" name="comment_id" value="<?= (int)$rep['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </div>
                <div style="white-space: pre-line;"><?= e($rep['content']) ?></div>
                <?php if ($canManageRep): ?>
                  <form method="post" id="edit-<?= (int)$rep['id'] ?>" style="display:none; margin-top:8px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="edit_comment">
                    <input type="hidden" name="comment_id" value="<?= (int)$rep['id'] ?>">
                    <textarea name="content" rows="2" required><?= e($rep['content']) ?></textarea>
                    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:6px;">Lưu sửa</button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <aside>
    <div class="card">
      <h2 class="card-title" style="margin-bottom: 12px;">Thông tin liên hệ chủ phòng</h2>
      <p style="margin: 6px 0;"><strong>Người đăng:</strong> <?= e($room['author_name']) ?></p>
      <p style="margin: 6px 0;"><strong>Điện thoại:</strong> <?= e($room['author_phone'] ?: 'Chưa cập nhật') ?></p>
      <p style="margin: 6px 0;"><strong>Email:</strong> <?= e($room['author_email'] ?: 'Chưa cập nhật') ?></p>
      <p style="margin: 6px 0;"><strong>Ngày đăng:</strong> <?= e(format_datetime_vn($room['created_at'])) ?></p>
      <a href="contact.php?subject=<?= urlencode('Hỏi thuê phòng ' . $room['room_code']) ?>" class="btn btn-primary btn-block" style="margin-top: 12px;">Gửi lời nhắn liên hệ</a>

      <?php if ($user && $room['status'] === 'available'): ?>
        <hr style="border:none; border-top:1px solid var(--border); margin: 16px 0;">
        <form method="post" onsubmit="return confirm('Gửi báo cáo phòng này đã được cho thuê?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="report_rented">
          <div class="form-group" style="margin-bottom: 8px;">
            <label for="report_note">Báo cáo phòng đã thuê</label>
            <input type="text" id="report_note" name="report_note" placeholder="Ghi chú (VD: Đã liên hệ chủ trọ báo hết phòng)">
          </div>
          <button type="submit" class="btn btn-warning btn-sm btn-block">Gửi báo cáo đã thuê</button>
        </form>
      <?php endif; ?>
    </div>
  </aside>
</div>

<script>
function toggleBox(id) {
  var el = document.getElementById(id);
  if (el) el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'block' : 'none';
}
</script>

<?php require __DIR__ . '/includes/public_bottom.php'; ?>
