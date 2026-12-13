<?php
declare(strict_types=1);
require_once __DIR__ . '/../bootstrap.php';
requireMethod('POST');
$user = authenticate($pdo);
$fields = newsFields(jsonBody());
$pdo->beginTransaction();
FileModel::validateThumbnail($pdo, $fields['thumbnail'] ?? null, (int) $user['id']);
$news = News::create($pdo, (int) $user['id'], $fields);
$pdo->commit();
respond(201, 'Tạo tin tức thành công.', $news);
