<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$key = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_GET['k'] ?? 'default')) ?: 'default';
$code = isset($_GET['refresh']) ? generate_captcha($key) : get_captcha($key);

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$lettersSvg = '';
$len = strlen($code);
for ($i = 0; $i < $len; $i++) {
    $x = 18 + ($i * 25);
    $y = 29 + random_int(-3, 4);
    $rot = random_int(-14, 14);
    $ch = htmlspecialchars($code[$i], ENT_QUOTES, 'UTF-8');
    $lettersSvg .= sprintf(
        '<text x="%d" y="%d" font-family="Consolas, monospace" font-size="22" font-weight="700" fill="#111827" transform="rotate(%d %d %d)">%s</text>',
        $x, $y, $rot, $x, $y, $ch
    );
}

$linesSvg = '';
for ($i = 0; $i < 4; $i++) {
    $linesSvg .= sprintf(
        '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#9ca3af" stroke-width="1" opacity="0.7"/>',
        random_int(0, 40), random_int(5, 38), random_int(110, 150), random_int(5, 38)
    );
}

echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="42" viewBox="0 0 150 42">';
echo '<rect width="150" height="42" rx="5" fill="#f3f4f6" stroke="#d1d5db"/>';
echo $linesSvg . $lettersSvg;
echo '</svg>';
