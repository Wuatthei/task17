<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('POST');
$body = jsonBody();
$email = emailField($body);
$password = passwordField($body);
$user = User::findByEmail($pdo, $email);
if (!$user || !password_verify($password, $user['password'])) {
    fail(401, 'Email hoặc mật khẩu không đúng.');
}
// Token gốc chỉ gửi một lần cho client; database chỉ lưu SHA-256.
$token = bin2hex(random_bytes(32));
$expiresAt = gmdate('Y-m-d H:i:s', time() + TOKEN_EXPIRE);
$statement = $pdo->prepare('INSERT INTO access_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :hash, :expires_at)');
$statement->execute(['user_id' => $user['id'], 'hash' => hash('sha256', $token), 'expires_at' => $expiresAt]);
respond(200, 'Đăng nhập thành công.', [
    'user' => User::publicData($user), 'access_token' => $token, 'token_type' => 'Bearer',
    'expires_in' => TOKEN_EXPIRE, 'expires_at' => $expiresAt . ' UTC',
]);
