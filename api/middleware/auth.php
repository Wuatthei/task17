<?php
declare(strict_types=1);

function authenticate(PDO $pdo): array
{
    $hash = hash('sha256', bearerToken());
    $statement = $pdo->prepare(
        'SELECT u.id, u.name, u.email, u.created_at, u.updated_at, t.id AS token_id
         FROM access_tokens t JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = :hash AND t.expires_at > UTC_TIMESTAMP() LIMIT 1'
    );
    $statement->execute(['hash' => $hash]);
    $user = $statement->fetch();
    if (!$user) {
        fail(401, 'Access Token không hợp lệ hoặc đã hết hạn.');
    }
    return $user;
}
