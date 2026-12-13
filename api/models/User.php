<?php
declare(strict_types=1);

final class User
{
    public static function findByEmail(PDO $pdo, string $email): array|false
    {
        $statement = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => $email]);
        return $statement->fetch();
    }

    public static function create(PDO $pdo, string $name, string $email, string $password): array
    {
        $statement = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (:name, :email, :password)');
        try {
            $statement->execute(['name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                fail(409, 'Email đã được sử dụng.');
            }
            throw $error;
        }
        $statement = $pdo->prepare('SELECT id, name, email, created_at, updated_at FROM users WHERE id = :id');
        $statement->execute(['id' => $pdo->lastInsertId()]);
        return $statement->fetch();
    }

    public static function publicData(array $user): array
    {
        return array_intersect_key($user, array_flip(['id', 'name', 'email', 'created_at', 'updated_at']));
    }
}
