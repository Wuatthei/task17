<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('GET');
$user = authenticate($pdo);
[$page, $limit] = pagination();
respond(200, 'Sắp xếp tin tức thành công.', News::listing(
    $pdo, $page, $limit, (int) $user['id'], null, null,
    queryString('sort_by', 'created_at'), strtolower(queryString('order', 'desc'))
));
