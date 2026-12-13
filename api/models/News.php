<?php
declare(strict_types=1);

final class News
{
    public static function find(PDO $pdo, int $id, bool $lock = false): array|false
    {
        $statement = $pdo->prepare('SELECT * FROM news WHERE id = :id' . ($lock ? ' FOR UPDATE' : ''));
        $statement->execute(['id' => $id]);
        return $statement->fetch();
    }

    public static function publishedDetail(PDO $pdo, int $id): array|false
    {
        $statement = $pdo->prepare(
            "SELECT n.*, u.name AS author_name FROM news n JOIN users u ON u.id = n.author_id
             WHERE n.id = :id AND n.status = 'published'"
        );
        $statement->execute(['id' => $id]);
        return $statement->fetch();
    }

    public static function create(PDO $pdo, int $userId, array $fields): array
    {
        $statement = $pdo->prepare(
            'INSERT INTO news (title, description, content, thumbnail, author_id, status)
             VALUES (:title, :description, :content, :thumbnail, :author_id, :status)'
        );
        $statement->execute($fields + ['thumbnail' => null, 'author_id' => $userId]);
        return self::find($pdo, (int) $pdo->lastInsertId());
    }

    public static function update(PDO $pdo, int $id, array $fields): array
    {
        // Tên cột lấy từ danh sách cố định, giá trị luôn được bind.
        $sets = [];
        $parameters = ['id' => $id];
        foreach (['title', 'description', 'content', 'thumbnail', 'status'] as $column) {
            if (array_key_exists($column, $fields)) {
                $sets[] = "$column = :$column";
                $parameters[$column] = $fields[$column];
            }
        }
        $statement = $pdo->prepare('UPDATE news SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $statement->execute($parameters);
        return self::find($pdo, $id);
    }

    public static function delete(PDO $pdo, int $id): void
    {
        $statement = $pdo->prepare('DELETE FROM news WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public static function listing(PDO $pdo, int $page, int $limit, ?int $owner = null,
        ?string $keyword = null, ?string $status = null, string $sortBy = 'created_at', string $order = 'desc'): array
    {
        $allowed = ['id', 'title', 'created_at', 'updated_at'];
        if (!in_array($sortBy, $allowed, true) || !in_array($order, ['asc', 'desc'], true)) {
            fail(422, 'Trường hoặc chiều sắp xếp không hợp lệ.');
        }
        $conditions = [];
        $parameters = [];
        if ($owner !== null) {
            $conditions[] = 'n.author_id = :owner';
            $parameters['owner'] = $owner;
        } else {
            $status = 'published';
        }
        if ($status !== null) {
            if (!in_array($status, ['draft', 'published'], true)) {
                fail(422, 'Trạng thái chỉ nhận draft hoặc published.');
            }
            $conditions[] = 'n.status = :status';
            $parameters['status'] = $status;
        }
        if ($keyword !== null && $keyword !== '') {
            if (mb_strlen($keyword, 'UTF-8') > 200) {
                fail(422, 'Từ khóa tối đa 200 ký tự.');
            }
            // Escape ký tự wildcard để tìm đúng nội dung người dùng nhập.
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $conditions[] = "(n.title LIKE :k1 ESCAPE '!' OR n.description LIKE :k2 ESCAPE '!' OR n.content LIKE :k3 ESCAPE '!' OR n.status LIKE :k4 ESCAPE '!')";
            $parameters += ['k1' => $pattern, 'k2' => $pattern, 'k3' => $pattern, 'k4' => $pattern];
        }
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $count = $pdo->prepare('SELECT COUNT(*) FROM news n' . $where);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $tieBreaker = $sortBy === 'id' ? '' : ', n.id ' . strtoupper($order);
        $statement = $pdo->prepare(
            'SELECT n.id, n.title, n.description, n.thumbnail, n.author_id, n.status, n.created_at, n.updated_at, u.name AS author_name
             FROM news n JOIN users u ON u.id = n.author_id' . $where .
            ' ORDER BY n.' . $sortBy . ' ' . strtoupper($order) . $tieBreaker . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $statement->execute();
        return ['items' => $statement->fetchAll(), 'pagination' => [
            'page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => (int) ceil($total / $limit),
        ]];
    }
}
