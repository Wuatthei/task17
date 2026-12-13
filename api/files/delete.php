<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('DELETE');
$user = authenticate($pdo);
$id = queryInteger('id');
$pdo->beginTransaction();
$file = FileModel::find($pdo, $id, true);
if (!$file) {
    fail(404, 'Không tìm thấy file.');
}
requireOwner((int) $file['uploaded_by'], (int) $user['id']);
$statement = $pdo->prepare('SELECT id FROM news WHERE thumbnail = :path LIMIT 1 FOR UPDATE');
$statement->execute(['path' => $file['file_path']]);
if ($statement->fetch()) {
    fail(409, 'File đang được dùng làm ảnh đại diện. Hãy gỡ ảnh khỏi bài viết trước.');
}
$path = FileModel::physicalPath($file);
$quarantine = null;
try {
    // Đổi tên tạm để có thể phục hồi file nếu thao tác database thất bại.
    if (is_file($path)) {
        $quarantine = UPLOAD_PATH . '/.trash-' . bin2hex(random_bytes(16));
        if (!rename($path, $quarantine)) {
            fail(500, 'Không thể xóa file vật lý.');
        }
    }
    FileModel::delete($pdo, $id);
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($quarantine !== null && is_file($quarantine) && !rename($quarantine, $path)) {
        error_log('Task17: không phục hồi được file sau lỗi xóa.');
    }
    throw $error;
}
if ($quarantine !== null && !unlink($quarantine)) {
    fail(500, 'Đã xóa bản ghi nhưng chưa dọn được file tạm trên máy chủ.');
}
respond(200, 'Xóa file thành công.');
