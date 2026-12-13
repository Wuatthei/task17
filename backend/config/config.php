<?php
declare(strict_types=1);

// Tái sử dụng điểm kết nối cũ; giá trị mặc định giữ nguyên cấu hình ban đầu.
require_once dirname(__DIR__, 2) . '/api/helpers/env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');

$host = env('DB_HOST', '127.0.0.1');
$port = (int) env('DB_PORT', '3307');
$dbname = env('DB_NAME', 'task17');
$username = env('DB_USER', 'root');
$password = env('DB_PASSWORD', '');

$pdo = new PDO(
    "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
    $username,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
$pdo->exec("SET time_zone = '+00:00'");
