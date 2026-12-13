<?php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);
require_once __DIR__ . '/helpers/response.php';

// Không gửi lỗi SQL, mật khẩu hoặc token hash về phía người gọi API.
set_exception_handler(function (Throwable $error): void {
    global $pdo;
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($error instanceof ApiException) {
        respond($error->status, $error->getMessage(), $error->details);
    }
    // Chỉ ghi loại lỗi, tránh vô tình ghi dữ liệu nhạy cảm trong câu SQL.
    error_log('Task17 API: ' . get_class($error) . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
    respond(500, 'Lỗi máy chủ. Vui lòng thử lại sau.');
});

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/helpers/request.php';
require_once __DIR__ . '/helpers/validator.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/News.php';
require_once __DIR__ . '/models/File.php';
require_once __DIR__ . '/middleware/auth.php';
