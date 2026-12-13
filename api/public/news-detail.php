<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('GET');
$news = News::publishedDetail($pdo, queryInteger('id'));
if (!$news) {
    fail(404, 'Không tìm thấy bài viết đã xuất bản.');
}
respond(200, 'Lấy chi tiết tin tức thành công.', $news);
