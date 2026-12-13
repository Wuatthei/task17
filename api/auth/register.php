<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('POST');
$body = jsonBody();
$name = textField($body, 'name', 100);
$email = emailField($body);
$password = passwordField($body, true);
if (User::findByEmail($pdo, $email)) {
    fail(409, 'Email đã được sử dụng.');
}
respond(201, 'Đăng ký thành công.', User::create($pdo, $name, $email, $password));
