<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('GET');
$user = authenticate($pdo);
[$page, $limit] = pagination();
respond(200, 'Tìm kiếm tin tức thành công.', News::listing(
    $pdo, $page, $limit, (int) $user['id'], queryString('keyword'), queryString('status')
));
