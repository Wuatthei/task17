<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('POST');
$user = authenticate($pdo);
$statement = $pdo->prepare('DELETE FROM access_tokens WHERE id = :id AND user_id = :user_id');
$statement->execute(['id' => $user['token_id'], 'user_id' => $user['id']]);
respond(200, 'Đăng xuất thành công.');
