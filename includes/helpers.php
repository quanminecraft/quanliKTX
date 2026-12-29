<?php
declare(strict_types=1);

const ROOM_TYPES = ['Phòng trọ', 'Ký túc xá', 'Chung cư mini', 'Ở ghép'];
const AMENITY_OPTIONS = [
    'Điều hòa',
    'Nóng lạnh',
    'Wi-Fi',
    'Gác lửng',
    'Máy giặt',
    'Tủ lạnh',
    'Chỗ để xe',
    'An ninh 24/7',
    'Giờ giấc tự do',
];

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_vnd(int|float $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

function format_date_vn(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts !== false ? date('d/m/Y', $ts) : $date;
}

function format_datetime_vn(?string $dt): string
{
    if (!$dt) {
        return '-';
    }
    $ts = strtotime($dt);
    return $ts !== false ? date('d/m/Y H:i', $ts) : $dt;
}

function parse_amenities(?string $raw): array
{
    if (!$raw) {
        return [];
    }
    $items = array_map('trim', explode(',', $raw));
    return array_values(array_filter($items, static fn(string $v): bool => $v !== ''));
}

function calculate_invoice_total(
    int $roomFee,
    int $elecOld,
    int $elecNew,
    int $elecPrice,
    int $waterOld,
    int $waterNew,
    int $waterPrice
): ?int {
    if ($roomFee < 0 || $elecOld < 0 || $elecNew < 0 || $elecPrice < 0 || $waterOld < 0 || $waterNew < 0 || $waterPrice < 0) {
        return null;
    }
    if ($elecNew < $elecOld || $waterNew < $waterOld) {
        return null;
    }

    return $roomFee + (($elecNew - $elecOld) * $elecPrice) + (($waterNew - $waterOld) * $waterPrice);
}

function resolve_room_status(string $currentStatus, int $activeCount, int $capacity): string
{
    if ($currentStatus === 'maintenance' || $currentStatus === 'rented') {
        return $currentStatus;
    }
    return $activeCount >= $capacity ? 'full' : 'available';
}

function sync_room_status(PDO $pdo, int $roomId): void
{
    $stmt = $pdo->prepare('SELECT capacity, status FROM rooms WHERE id = ?');
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
    if (!$room) {
        return;
    }

    $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM contracts WHERE room_id = ? AND status = 'active'");
    $cntStmt->execute([$roomId]);
    $activeCount = (int)$cntStmt->fetchColumn();

    $newStatus = resolve_room_status((string)$room['status'], $activeCount, (int)$room['capacity']);
    if ($newStatus !== $room['status']) {
        $upd = $pdo->prepare('UPDATE rooms SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $roomId]);
    }
}

function room_status_badge(string $status): string
{
    return match ($status) {
        'available' => '<span class="badge badge-success">Còn phòng</span>',
        'rented' => '<span class="badge badge-muted">Đã cho thuê</span>',
        'full' => '<span class="badge badge-warning">Đã đầy</span>',
        'maintenance' => '<span class="badge badge-danger">Bảo trì</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function approval_status_badge(string $status): string
{
    return match ($status) {
        'approved' => '<span class="badge badge-success">Đã duyệt</span>',
        'pending' => '<span class="badge badge-warning">Chờ duyệt</span>',
        'rejected' => '<span class="badge badge-danger">Từ chối</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function contract_status_badge(string $status): string
{
    return match ($status) {
        'active' => '<span class="badge badge-success">Đang ở</span>',
        'ended' => '<span class="badge badge-muted">Đã trả phòng</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function invoice_status_badge(string $status): string
{
    return match ($status) {
        'paid' => '<span class="badge badge-success">Đã thanh toán</span>',
        'unpaid' => '<span class="badge badge-danger">Chưa thanh toán</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

function contact_status_badge(string $status): string
{
    return match ($status) {
        'processed' => '<span class="badge badge-success">Đã xử lý</span>',
        'new' => '<span class="badge badge-warning">Mới</span>',
        default => '<span class="badge">' . e($status) . '</span>',
    };
}

/**
 * Upload 1 anh an toan (kiem tra dung luong <= 5MB va MIME anh).
 */
function save_uploaded_image(array $file, string $subDir): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }

    $tmpPath = (string)($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string)finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $extMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($extMap[$mime])) {
        return null;
    }

    $rootDir = dirname(__DIR__);
    $targetDir = $rootDir . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subDir;
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }

    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $extMap[$mime];
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpPath, $destPath)) {
        return null;
    }

    return 'uploads/' . $subDir . '/' . $filename;
}

/**
 * Luu nhieu anh tu input name="images[]" cho mot phong.
 */
function save_room_uploaded_images(PDO $pdo, int $roomId, array $files): int
{
    if (empty($files['name']) || !is_array($files['name'])) {
        return 0;
    }

    $saved = 0;
    $count = count($files['name']);
    $hasPrimary = (int)$pdo->query("SELECT COUNT(*) FROM room_images WHERE room_id = " . (int)$roomId . " AND is_primary = 1")->fetchColumn() > 0;

    for ($i = 0; $i < $count; $i++) {
        $single = [
            'name' => $files['name'][$i] ?? '',
            'type' => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$i] ?? 0,
        ];
        $path = save_uploaded_image($single, 'rooms');
        if ($path !== null) {
            $isPrimary = (!$hasPrimary && $saved === 0) ? 1 : 0;
            $ins = $pdo->prepare('INSERT INTO room_images (room_id, image_path, is_primary) VALUES (?, ?, ?)');
            $ins->execute([$roomId, $path, $isPrimary]);
            $saved++;
        }
    }
    return $saved;
}

function build_query_url(string $base, array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            unset($params[$k]);
        }
    }
    $qs = http_build_query($params);
    return $qs !== '' ? $base . '?' . $qs : $base;
}
