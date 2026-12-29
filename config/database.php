<?php
declare(strict_types=1);

const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'quanlyktx';
const DB_USER = 'root';
const DB_PASS = '';

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>Lỗi kết nối CSDL</title>';
        echo '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f6f9;padding:40px;color:#1e293b}';
        echo '.box{max-width:680px;margin:0 auto;background:#fff;padding:28px;border-radius:10px;border:1px solid #e2e8f0;box-shadow:0 4px 16px rgba(0,0,0,.05)}';
        echo 'code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:13px}h2{margin-top:0;color:#b91c1c}</style></head><body>';
        echo '<div class="box"><h2>Không thể kết nối MySQL (XAMPP)</h2>';
        echo '<p>Kiểm tra lại các bước sau:</p><ol>';
        echo '<li>Mở <strong>XAMPP Control Panel</strong> và bật dịch vụ <strong>MySQL</strong>.</li>';
        echo '<li>Mở phpMyAdmin (<code>http://localhost/phpmyadmin</code>) và import file <code>database/quanlyktx.sql</code>.</li>';
        echo '<li>Nếu MySQL có đặt mật khẩu hoặc đổi port, cập nhật lại trong <code>config/database.php</code>.</li>';
        echo '</ol><p><strong>Chi tiết lỗi:</strong> <code>' . $msg . '</code></p></div></body></html>';
        exit;
    }
}
