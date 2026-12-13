<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('PUT');
$user = authenticate($pdo);
$id = queryInteger('id');
$fields = newsFields(jsonBody(), true);
$pdo->beginTransaction();
$news = News::find($pdo, $id, true);
if (!$news) {
    fail(404, 'Không tìm thấy bài viết.');
}
requireOwner((int) $news['author_id'], (int) $user['id']);
if (array_key_exists('thumbnail', $fields)) {
    FileModel::validateThumbnail($pdo, $fields['thumbnail'], (int) $user['id']);
}
$news = News::update($pdo, $id, $fields);
$pdo->commit();
respond(200, 'Cập nhật tin tức thành công.', $news);
