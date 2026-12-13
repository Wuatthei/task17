<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('DELETE');
$user = authenticate($pdo);
$id = queryInteger('id');
$pdo->beginTransaction();
$news = News::find($pdo, $id, true);
if (!$news) {
    fail(404, 'Không tìm thấy bài viết.');
}
requireOwner((int) $news['author_id'], (int) $user['id']);
News::delete($pdo, $id);
$pdo->commit();
respond(200, 'Xóa tin tức thành công.');
