<?php
declare(strict_types=1);

final class FileModel
{
    public static function find(PDO $pdo, int $id, bool $lock = false): array|false
    {
        $statement = $pdo->prepare('SELECT * FROM files WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''));
        $statement->execute(['id' => $id]);
        return $statement->fetch();
    }

    public static function validateThumbnail(PDO $pdo, mixed $path, int $userId): void
    {
        if ($path === null) {
            return;
        }
        $statement = $pdo->prepare('SELECT * FROM files WHERE file_path = :path FOR UPDATE');
        $statement->execute(['path' => $path]);
        $file = $statement->fetch();
        if (!$file || !str_starts_with($file['file_type'], 'image/')) {
            fail(422, 'thumbnail phải là file ảnh đã được tải lên.');
        }
        requireOwner((int) $file['uploaded_by'], $userId);
        if (!is_file(self::physicalPath($file))) {
            fail(422, 'File ảnh không còn tồn tại trên máy chủ.');
        }
    }

    public static function physicalPath(array $file): string
    {
        $name = $file['file_name'];
        if (!preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp|pdf)$/D', $name)
            || $file['file_path'] !== 'uploads/' . $name) {
            fail(403, 'Đường dẫn file không hợp lệ.');
        }
        $root = realpath(UPLOAD_PATH);
        $path = UPLOAD_PATH . DIRECTORY_SEPARATOR . $name;
        if (!$root || is_link($path)) {
            fail(403, 'Đường dẫn file không an toàn.');
        }
        $real = realpath($path);
        if ($real !== false && dirname($real) !== $root) {
            fail(403, 'File nằm ngoài thư mục uploads.');
        }
        return $real !== false ? $real : $path;
    }

    public static function create(PDO $pdo, array $data): array
    {
        $statement = $pdo->prepare(
            'INSERT INTO files (original_name, file_name, file_path, file_type, file_size, uploaded_by)
             VALUES (:original_name, :file_name, :file_path, :file_type, :file_size, :uploaded_by)'
        );
        $statement->execute($data);
        $file = self::find($pdo, (int) $pdo->lastInsertId());
        $file['url'] = APP_URL . '/' . $file['file_path'];
        return $file;
    }

    public static function delete(PDO $pdo, int $id): void
    {
        $statement = $pdo->prepare('DELETE FROM files WHERE id = :id');
        $statement->execute(['id' => $id]);
    }
}
