<?php
declare(strict_types=1);

function textField(array $body, string $field, int $maximum, bool $allowEmpty = false, bool $trim = true): string
{
    if (!isset($body[$field]) || !is_string($body[$field])) {
        fail(422, "Trường $field phải là chuỗi.");
    }
    $value = $trim ? trim($body[$field]) : $body[$field];
    $length = mb_strlen($value, 'UTF-8');
    if ((!$allowEmpty && trim($value) === '') || $length > $maximum || str_contains($value, "\0")) {
        fail(422, "Trường $field không được trống và tối đa $maximum ký tự.");
    }
    return $value;
}

function emailField(array $body): string
{
    $email = strtolower(textField($body, 'email', 254));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        fail(422, 'Email không đúng định dạng.');
    }
    return $email;
}

function passwordField(array $body, bool $register = false): string
{
    $password = textField($body, 'password', 72, false, false);
    // PASSWORD_DEFAULT của PHP 8.2 dùng bcrypt, chỉ xử lý tối đa 72 byte.
    if (strlen($password) > 72 || ($register && mb_strlen($password, 'UTF-8') < 8)) {
        fail(422, 'Mật khẩu cần ít nhất 8 ký tự và không vượt quá 72 byte.');
    }
    return $password;
}

function newsFields(array $body, bool $partial = false): array
{
    $fields = [];
    foreach (['title' => 255, 'description' => 2000, 'content' => 200000] as $key => $maximum) {
        if (!$partial || array_key_exists($key, $body)) {
            $fields[$key] = textField($body, $key, $maximum, $key === 'description');
        }
    }
    if (!$partial || array_key_exists('status', $body)) {
        $status = array_key_exists('status', $body) ? $body['status'] : 'draft';
        if (!is_string($status) || !in_array($status, ['draft', 'published'], true)) {
            fail(422, 'Trạng thái chỉ nhận draft hoặc published.');
        }
        $fields['status'] = $status;
    }
    if (array_key_exists('thumbnail', $body)) {
        if ($body['thumbnail'] !== null && !is_string($body['thumbnail'])) {
            fail(422, 'thumbnail phải là đường dẫn file ảnh đã tải lên hoặc null.');
        }
        $fields['thumbnail'] = $body['thumbnail'];
    }
    if ($partial && !$fields) {
        fail(422, 'Cần ít nhất một trường để cập nhật.');
    }
    return $fields;
}

function requireOwner(int $ownerId, int $userId): void
{
    if ($ownerId !== $userId) {
        fail(403, 'Bạn không có quyền thao tác dữ liệu này.');
    }
}
