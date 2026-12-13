<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require_once dirname(__DIR__) . '/api/config/constants.php';
require_once dirname(__DIR__) . '/api/config/database.php';
// CREATE TABLE IF NOT EXISTS có thể chạy lại, không ghi đè dữ liệu hiện hữu.
$pdo->exec(file_get_contents(__DIR__ . '/migration.sql'));
echo "Đã bổ sung cấu trúc bảng cho database hiện tại.\n";
