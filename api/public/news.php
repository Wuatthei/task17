<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('GET');
[$page, $limit] = pagination();
respond(200, 'Lấy danh sách tin tức thành công.', News::listing($pdo, $page, $limit));
