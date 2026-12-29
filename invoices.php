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
        $contractId = (int)($_POST['contract_id'] ?? 0);
        $billingMonth = trim((string)($_POST['billing_month'] ?? ''));
        $elecOld = (int)($_POST['electricity_old'] ?? 0);
        $elecNew = (int)($_POST['electricity_new'] ?? 0);
        $elecPrice = (int)($_POST['electricity_price'] ?? 3500);
        $waterOld = (int)($_POST['water_old'] ?? 0);
        $waterNew = (int)($_POST['water_new'] ?? 0);
        $waterPrice = (int)($_POST['water_price'] ?? 15000);

        if ($contractId <= 0 || !preg_match('/^\d{4}-\d{2}$/', $billingMonth)) {
            set_flash('error', 'Vui lòng chọn hợp đồng và tháng thu tiền hợp lệ (YYYY-MM).');
            redirect('invoices.php');
        }

        $cStmt = $pdo->prepare("SELECT id, monthly_fee FROM contracts WHERE id = ? AND status = 'active'");
        $cStmt->execute([$contractId]);
        $contract = $cStmt->fetch();
        if (!$contract) {
            set_flash('error', 'Hợp đồng không tồn tại hoặc đã kết thúc.');
            redirect('invoices.php');
        }

        $roomFee = (int)$contract['monthly_fee'];
        $total = calculate_invoice_total($roomFee, $elecOld, $elecNew, $elecPrice, $waterOld, $waterNew, $waterPrice);
        if ($total === null) {
            set_flash('error', 'Chỉ số điện/nước mới phải lớn hơn hoặc bằng chỉ số cũ và không được âm.');
            redirect('invoices.php');
        }

        $invoiceCode = 'BILL-' . str_replace('-', '', $billingMonth) . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        try {
            $ins = $pdo->prepare("
                INSERT INTO invoices (
                    invoice_code, contract_id, billing_month, room_fee,
                    electricity_old, electricity_new, electricity_price,
                    water_old, water_new, water_price, total_amount, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid')
            ");
            $ins->execute([
                $invoiceCode, $contractId, $billingMonth, $roomFee,
                $elecOld, $elecNew, $elecPrice,
                $waterOld, $waterNew, $waterPrice, $total
            ]);
            set_flash('success', "Đã lập hóa đơn $invoiceCode (Tổng: " . format_vnd($total) . ").");
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                set_flash('error', "Hợp đồng này đã có hóa đơn cho tháng $billingMonth.");
            } else {
                set_flash('error', 'Lỗi lập hóa đơn: ' . $e->getMessage());
            }
        }
        redirect('invoices.php');
    }

    if ($action === 'mark_paid') {
        $id = (int)($_POST['id'] ?? 0);
        $upd = $pdo->prepare("UPDATE invoices SET status = 'paid', paid_at = NOW() WHERE id = ? AND status = 'unpaid'");
        $upd->execute([$id]);
        if ($upd->rowCount() > 0) {
            set_flash('success', 'Đã xác nhận thanh toán hóa đơn.');
        } else {
            set_flash('error', 'Hóa đơn không tồn tại hoặc đã thanh toán trước đó.');
        }
        redirect('invoices.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $del = $pdo->prepare("DELETE FROM invoices WHERE id = ? AND status = 'unpaid'");
        $del->execute([$id]);
        if ($del->rowCount() > 0) {
            set_flash('success', 'Đã xóa hóa đơn chưa thanh toán.');
        } else {
            set_flash('error', 'Chỉ có thể xóa hóa đơn ở trạng thái chưa thanh toán.');
        }
        redirect('invoices.php');
    }
}

$activeContracts = $pdo->query("
    SELECT c.id, c.contract_code, c.monthly_fee, s.student_code, s.full_name, r.room_code
    FROM contracts c
    JOIN students s ON s.id = c.student_id
    JOIN rooms r ON r.id = c.room_id
    WHERE c.status = 'active'
    ORDER BY r.room_code ASC, s.full_name ASC
")->fetchAll();

$filterMonth = trim((string)($_GET['month'] ?? ''));
$filterStatus = (string)($_GET['status'] ?? '');

$where = [];
$params = [];
if ($filterMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $filterMonth)) {
    $where[] = 'i.billing_month = ?';
    $params[] = $filterMonth;
}
if (in_array($filterStatus, ['paid', 'unpaid'], true)) {
    $where[] = 'i.status = ?';
    $params[] = $filterStatus;
}

$sql = "
    SELECT i.*, c.contract_code, s.student_code, s.full_name, r.room_code
    FROM invoices i
    JOIN contracts c ON c.id = i.contract_id
    JOIN students s ON s.id = c.student_id
    JOIN rooms r ON r.id = c.room_id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY i.billing_month DESC, i.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

$pageTitle = 'Hóa đơn & Điện nước';
$activePage = 'invoices';
require __DIR__ . '/includes/layout_top.php';
?>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Lập hóa đơn mới</h2>
  </div>

  <?php if (empty($activeContracts)): ?>
    <p class="muted">Chưa có hợp đồng đang hiệu lực để lập hóa đơn. Hãy <a href="contracts.php">lập hợp đồng</a> trước.</p>
  <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <div class="form-grid">
        <div class="form-group">
          <label for="contract_id">Hợp đồng / Sinh viên *</label>
          <select id="contract_id" name="contract_id" required>
            <option value="">-- Chọn hợp đồng --</option>
            <?php foreach ($activeContracts as $ac): ?>
              <option value="<?= (int)$ac['id'] ?>">
                <?= e($ac['room_code']) ?> - <?= e($ac['full_name']) ?> (<?= e($ac['contract_code']) ?>, <?= e(format_vnd((int)$ac['monthly_fee'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="billing_month">Tháng thu *</label>
          <input type="month" id="billing_month" name="billing_month" required value="<?= date('Y-m') ?>">
        </div>

        <div class="form-group">
          <label for="electricity_old">Chỉ số điện cũ (kWh)</label>
          <input type="number" id="electricity_old" name="electricity_old" min="0" required value="0">
        </div>

        <div class="form-group">
          <label for="electricity_new">Chỉ số điện mới (kWh)</label>
          <input type="number" id="electricity_new" name="electricity_new" min="0" required value="20">
        </div>

        <div class="form-group">
          <label for="electricity_price">Đơn giá điện (VNĐ/kWh)</label>
          <input type="number" id="electricity_price" name="electricity_price" min="0" step="100" required value="3500">
        </div>

        <div class="form-group">
          <label for="water_old">Chỉ số nước cũ (m³)</label>
          <input type="number" id="water_old" name="water_old" min="0" required value="0">
        </div>

        <div class="form-group">
          <label for="water_new">Chỉ số nước mới (m³)</label>
          <input type="number" id="water_new" name="water_new" min="0" required value="3">
        </div>

        <div class="form-group">
          <label for="water_price">Đơn giá nước (VNĐ/m³)</label>
          <input type="number" id="water_price" name="water_price" min="0" step="500" required value="15000">
        </div>
      </div>

      <div style="margin-top: 14px;">
        <button type="submit" class="btn btn-primary">Lập hóa đơn</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header">
    <h2 class="card-title">Danh sách hóa đơn (<?= count($invoices) ?>)</h2>
    <form method="get" class="filter-bar">
      <input type="month" name="month" value="<?= e($filterMonth) ?>">
      <select name="status">
        <option value="">Tất cả trạng thái</option>
        <option value="unpaid" <?= $filterStatus === 'unpaid' ? 'selected' : '' ?>>Chưa thanh toán</option>
        <option value="paid" <?= $filterStatus === 'paid' ? 'selected' : '' ?>>Đã thanh toán</option>
      </select>
      <button type="submit" class="btn btn-secondary">Lọc</button>
      <?php if ($filterMonth !== '' || $filterStatus !== ''): ?>
        <a href="invoices.php" class="btn btn-secondary">Xóa lọc</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã HĐơn</th>
          <th>Tháng</th>
          <th>Sinh viên / Phòng</th>
          <th class="text-right">Tiền phòng</th>
          <th class="text-right">Điện</th>
          <th class="text-right">Nước</th>
          <th class="text-right">Tổng tiền</th>
          <th>Trạng thái</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="9" class="muted">Không có hóa đơn phù hợp.</td></tr>
        <?php else: ?>
          <?php foreach ($invoices as $inv): ?>
            <?php
              $elecUsed = (int)$inv['electricity_new'] - (int)$inv['electricity_old'];
              $waterUsed = (int)$inv['water_new'] - (int)$inv['water_old'];
              $elecMoney = $elecUsed * (int)$inv['electricity_price'];
              $waterMoney = $waterUsed * (int)$inv['water_price'];
            ?>
            <tr>
              <td><strong><?= e($inv['invoice_code']) ?></strong></td>
              <td><?= e($inv['billing_month']) ?></td>
              <td><?= e($inv['full_name']) ?> <span class="muted">(<?= e($inv['room_code']) ?>)</span></td>
              <td class="text-right"><?= e(format_vnd((int)$inv['room_fee'])) ?></td>
              <td class="text-right"><?= $elecUsed ?> kWh<br><span class="muted"><?= e(format_vnd($elecMoney)) ?></span></td>
              <td class="text-right"><?= $waterUsed ?> m³<br><span class="muted"><?= e(format_vnd($waterMoney)) ?></span></td>
              <td class="text-right"><strong><?= e(format_vnd((int)$inv['total_amount'])) ?></strong></td>
              <td>
                <?= invoice_status_badge((string)$inv['status']) ?>
                <?php if (!empty($inv['paid_at'])): ?>
                  <div class="muted" style="font-size: 11px;"><?= e(date('d/m/Y H:i', strtotime((string)$inv['paid_at']))) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if ($inv['status'] === 'unpaid'): ?>
                  <div class="actions">
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="mark_paid">
                      <input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                      <button type="submit" class="btn btn-success btn-sm">Đã thu</button>
                    </form>
                    <form method="post" class="inline-form" onsubmit="return confirm('Xóa hóa đơn <?= e($inv['invoice_code']) ?>?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span class="muted">Hoàn tất</span>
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
