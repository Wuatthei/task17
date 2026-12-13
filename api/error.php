<?php
declare(strict_types=1);
// ErrorDocument cũng trả cùng cấu trúc JSON; không cần database.
require_once __DIR__ . '/helpers/response.php';
$status = (int) ($_SERVER['REDIRECT_STATUS'] ?? 404);
if (!in_array($status, [400, 403, 404, 405, 413, 415, 500], true)) {
    $status = 404;
}
$messages = [400 => 'Request không hợp lệ.', 403 => 'Không có quyền truy cập.',
    404 => 'Không tìm thấy đường dẫn.', 405 => 'Phương thức không được hỗ trợ.',
    413 => 'Request vượt quá dung lượng cho phép.', 415 => 'Định dạng không được hỗ trợ.', 500 => 'Lỗi máy chủ.'];
respond($status, $messages[$status]);
