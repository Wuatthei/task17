<?php
declare(strict_types=1);

function requireMethod(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        fail(405, 'Phương thức HTTP không được hỗ trợ.');
    }
}

function jsonBody(): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'application/json') {
        fail(415, 'Request phải sử dụng Content-Type: application/json.');
    }
    $raw = file_get_contents('php://input', false, null, 0, 1048577);
    if (strlen($raw) > 1048576) {
        fail(413, 'Nội dung JSON vượt quá 1 MB.');
    }
    try {
        $body = json_decode($raw, false, 64, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        fail(400, 'JSON không hợp lệ.');
    }
    if (!$body instanceof stdClass) {
        fail(400, 'Request Body phải là một JSON object.');
    }
    return get_object_vars($body);
}

function queryString(string $key, ?string $default = null): ?string
{
    if (!array_key_exists($key, $_GET)) {
        return $default;
    }
    if (!is_string($_GET[$key])) {
        fail(422, "Tham số $key không hợp lệ.");
    }
    return trim($_GET[$key]);
}

function queryInteger(string $key, ?int $default = null, int $maximum = 2147483647): int
{
    $value = queryString($key);
    if ($value === null && $default !== null) {
        return $default;
    }
    if ($value === null || !preg_match('/^[1-9][0-9]*$/D', $value)
        || strlen($value) > 10 || (int) $value > $maximum) {
        fail(422, "Tham số $key phải là số nguyên từ 1 đến $maximum.");
    }
    return (int) $value;
}

function pagination(): array
{
    return [queryInteger('page', 1, 1000000), queryInteger('limit', DEFAULT_PAGE_SIZE, 100)];
}

function multipartFile(string $field): array
{
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($type !== 'multipart/form-data') {
        fail(415, 'Request phải sử dụng multipart/form-data.');
    }
    // PHP có thể bỏ toàn bộ $_FILES khi body vượt post_max_size.
    if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > MAX_FILE_SIZE + 1048576) {
        fail(413, 'File vượt quá dung lượng cho phép.');
    }
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        fail(422, "Vui lòng chọn file tại trường $field.");
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        fail(413, 'File vượt quá dung lượng cho phép.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        fail(422, 'Vui lòng chọn file tải lên.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        fail($file['error'] === UPLOAD_ERR_PARTIAL ? 400 : 500, 'Không thể nhận file tải lên.');
    }
    return $file;
}

function bearerToken(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer ([a-f0-9]{64})$/iD', $header, $matches)) {
        fail(401, 'Vui lòng cung cấp Access Token hợp lệ.');
    }
    return $matches[1];
}
