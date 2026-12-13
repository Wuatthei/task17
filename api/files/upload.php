<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('POST');
$user = authenticate($pdo);
$file = multipartFile('file');
if (!is_uploaded_file($file['tmp_name'])) {
    fail(400, 'File tải lên không hợp lệ.');
}
$size = filesize($file['tmp_name']);
if ($size === false || $size === 0) {
    fail(422, 'File không được rỗng.');
}
if ($size > MAX_FILE_SIZE) {
    fail(413, 'File vượt quá dung lượng tối đa 5 MB.');
}
$originalName = basename(str_replace('\\', '/', $file['name']));
if (!mb_check_encoding($originalName, 'UTF-8') || mb_strlen($originalName, 'UTF-8') > 255) {
    fail(422, 'Tên file không hợp lệ hoặc vượt quá 255 ký tự.');
}
$extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
if (!isset(ALLOWED_FILE_TYPES[$extension]) || ALLOWED_FILE_TYPES[$extension] !== $mime) {
    fail(415, 'Chỉ cho phép JPG, JPEG, PNG, WEBP và PDF có MIME Type phù hợp.');
}
if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
    fail(415, 'Nội dung ảnh không hợp lệ.');
}
if (!is_dir(UPLOAD_PATH) && !mkdir(UPLOAD_PATH, 0755, true) && !is_dir(UPLOAD_PATH)) {
    fail(500, 'Không tạo được thư mục uploads.');
}
$fileName = bin2hex(random_bytes(16)) . '.' . $extension;
$destination = UPLOAD_PATH . DIRECTORY_SEPARATOR . $fileName;
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    fail(500, 'Không lưu được file tải lên.');
}
try {
    $data = FileModel::create($pdo, [
        'original_name' => $originalName, 'file_name' => $fileName, 'file_path' => 'uploads/' . $fileName,
        'file_type' => $mime, 'file_size' => $size, 'uploaded_by' => $user['id'],
    ]);
} catch (Throwable $error) {
    // Không để lại file mồ côi nếu ghi database thất bại.
    if (!unlink($destination)) {
        error_log('Task17: không dọn được file upload sau lỗi database.');
    }
    throw $error;
}
respond(201, 'Tải file lên thành công.', $data);
