<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require dirname(__DIR__) . '/api/config/constants.php';
require dirname(__DIR__) . '/api/config/database.php';

$base = APP_URL;
$run = 'task17test_' . bin2hex(random_bytes(6));
$results = [];
$users = [];
$tempFiles = [];
$newsIds = [];
$fileIds = [];
$initial = [];
foreach (['users', 'news', 'files', 'access_tokens'] as $table) {
    $initial[$table] = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
}
function check(string $name, bool $condition, string $details = ''): void
{
    global $results;
    $results[] = ['test' => $name, 'passed' => $condition, 'details' => $details];
    echo ($condition ? 'PASS ' : 'FAIL ') . $name . ($details !== '' ? ' (' . $details . ')' : '') . PHP_EOL;
    if (!$condition) {
        throw new RuntimeException('Kiểm thử thất bại: ' . $name);
    }
}
function http(string $method, string $path, mixed $body = null, ?string $token = null,
    bool $raw = false, bool $multipart = false): array
{
    global $base;
    $headers = [];
    if ($token !== null) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    if (!$multipart && $body !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    $handle = curl_init($base . $path);
    curl_setopt_array($handle, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 20]);
    if ($body !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, $multipart || $raw ? $body : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }
    $response = curl_exec($handle);
    if ($response === false) {
        throw new RuntimeException('HTTP không kết nối được: ' . curl_error($handle));
    }
    $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
    $type = curl_getinfo($handle, CURLINFO_CONTENT_TYPE);
    curl_close($handle);
    return ['status' => $status, 'json' => json_decode($response, true), 'body' => $response, 'type' => $type];
}
function api(string $name, int $expected, string $method, string $path, mixed $body = null,
    ?string $token = null, bool $raw = false, bool $multipart = false): array
{
    $response = http($method, $path, $body, $token, $raw, $multipart);
    $json = $response['json'];
    check($name, $response['status'] === $expected && is_array($json)
        && ($json['status'] ?? null) === $expected
        && ($json['success'] ?? null) === ($expected >= 200 && $expected < 300)
        && array_key_exists('data', $json) && is_string($json['message'] ?? null)
        && str_starts_with($response['type'] ?? '', 'application/json'), 'HTTP ' . $response['status']);
    return $json;
}
function fixture(string $suffix, string $bytes): string
{
    global $run, $tempFiles;
    $path = __DIR__ . '/' . $run . '-' . $suffix;
    file_put_contents($path, $bytes);
    $tempFiles[] = $path;
    return $path;
}
try {
    api('API index', 200, 'GET', '/api/');
    api('Project root', 200, 'GET', '/');
    api('Public news without token', 200, 'GET', '/api/public/news.php');
    api('Wrong HTTP method', 405, 'GET', '/api/auth/register.php');
    api('Malformed JSON', 400, 'POST', '/api/auth/register.php', '{bad', null, true);
    api('JSON array rejected', 400, 'POST', '/api/auth/register.php', [], null);
    api('Invalid registration email', 422, 'POST', '/api/auth/register.php', ['name' => 'Test', 'email' => 'wrong', 'password' => '12345678']);
    api('Short password', 422, 'POST', '/api/auth/register.php', ['name' => 'Test', 'email' => "$run@example.test", 'password' => '123']);
    api('Missing required fields', 422, 'POST', '/api/auth/register.php', (object) []);
    api('Invalid field type', 422, 'POST', '/api/auth/register.php', ['name' => [], 'email' => "$run@example.test", 'password' => '12345678']);
    $response = http('POST', '/api/auth/register.php');
    check('Missing JSON Content-Type', $response['status'] === 415 && $response['json']['status'] === 415);
    $password = 'Test17!_123456';
    foreach (['a', 'b'] as $letter) {
        $email = "$run.$letter@example.test";
        $created = api("Register user $letter", 201, 'POST', '/api/auth/register.php', ['name' => "Kiểm thử $letter", 'email' => $email, 'password' => $password]);
        $users[$letter] = ['id' => (int) $created['data']['id'], 'email' => $email];
        check("Register hides password $letter", !isset($created['data']['password']));
        $login = api("Login user $letter", 200, 'POST', '/api/auth/login.php', ['email' => $email, 'password' => $password]);
        $users[$letter]['token'] = $login['data']['access_token'];
        check("Login returns safe user $letter", !isset($login['data']['user']['password']) && strlen($users[$letter]['token']) === 64);
    }
    $a = $users['a']['token'];
    $b = $users['b']['token'];
    api('Duplicate email', 409, 'POST', '/api/auth/register.php', ['name' => 'Test', 'email' => strtoupper($users['a']['email']), 'password' => $password]);
    api('Wrong login password', 401, 'POST', '/api/auth/login.php', ['email' => $users['a']['email'], 'password' => 'wrongpass']);
    api('Login SQL injection rejected', 422, 'POST', '/api/auth/login.php', ['email' => "' OR 1=1 --", 'password' => $password]);
    $statement = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $statement->execute([$users['a']['id']]);
    $hash = $statement->fetchColumn();
    check('Database password is hashed', $hash !== $password && password_verify($password, $hash));
    $statement = $pdo->prepare('SELECT token_hash FROM access_tokens WHERE user_id = ?');
    $statement->execute([$users['a']['id']]);
    check('Database stores token SHA-256 only', $statement->fetchColumn() === hash('sha256', $a));
    foreach ([['POST', '/api/private/create.php'], ['PUT', '/api/private/update.php?id=1'],
        ['DELETE', '/api/private/delete.php?id=1'], ['GET', '/api/private/search.php'],
        ['GET', '/api/private/sort.php'], ['POST', '/api/files/upload.php'],
        ['DELETE', '/api/files/delete.php?id=1'], ['POST', '/api/auth/logout.php']] as [$method, $path]) {
        api('Requires auth: ' . $path, 401, $method, $path);
    }
    api('Invalid token', 401, 'GET', '/api/private/search.php', null, str_repeat('a', 64));
    api('Malformed token', 401, 'GET', '/api/private/search.php', null, 'bad');
    $expired = bin2hex(random_bytes(32));
    $statement = $pdo->prepare('INSERT INTO access_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
    $statement->execute([$users['a']['id'], hash('sha256', $expired), '2000-01-01 00:00:00']);
    api('Expired token', 401, 'GET', '/api/private/search.php', null, $expired);
    api('Create validation', 422, 'POST', '/api/private/create.php', ['title' => ''], $a);
    api('Invalid news status', 422, 'POST', '/api/private/create.php', ['title' => 't', 'description' => '', 'content' => 'c', 'status' => null], $a);
    $article = ['title' => "$run Công nghệ", 'description' => 'Mô tả kiểm thử', 'content' => 'Nội dung tiếng Việt', 'status' => 'published'];
    $created = api('Create published news', 201, 'POST', '/api/private/create.php', $article, $a);
    $published = (int) $created['data']['id'];
    $newsIds[] = $published;
    $article['title'] = "$run Bản nháp";
    $article['status'] = 'draft';
    $created = api('Create draft news', 201, 'POST', '/api/private/create.php', $article, $a);
    $draft = (int) $created['data']['id'];
    $newsIds[] = $draft;
    $detail = api('Public detail and author', 200, 'GET', "/api/public/news-detail.php?id=$published");
    check('Public detail author privacy', $detail['data']['author_name'] === 'Kiểm thử a' && !isset($detail['data']['password'], $detail['data']['email']));
    api('Draft hidden from detail', 404, 'GET', "/api/public/news-detail.php?id=$draft");
    $list = api('Public pagination', 200, 'GET', '/api/public/news.php?page=1&limit=100');
    $ids = array_column($list['data']['items'], 'id');
    check('Public list excludes drafts', in_array($published, $ids) && !in_array($draft, $ids));
    api('Missing article', 404, 'GET', '/api/public/news-detail.php?id=2147483647');
    foreach (['id=0', 'id=-1', 'id[]=1', 'id=1%20OR%201=1'] as $query) {
        api('Invalid id: ' . $query, 422, 'GET', '/api/public/news-detail.php?' . $query);
    }
    api('Invalid pagination', 422, 'GET', '/api/public/news.php?page=0&limit=101');
    api('Query array rejected', 422, 'GET', '/api/private/search.php?keyword[]=test', null, $a);
    $search = api('Search by title and page', 200, 'GET', '/api/private/search.php?keyword=' . urlencode($run) . '&page=1&limit=1', null, $a);
    check('Search pagination totals', $search['data']['pagination']['total'] === 2 && count($search['data']['items']) === 1);
    foreach (['Mô tả', 'Nội dung', 'draft'] as $word) {
        $search = api('Search text: ' . $word, 200, 'GET', '/api/private/search.php?keyword=' . urlencode($word), null, $a);
        check('Search matched: ' . $word, $search['data']['pagination']['total'] >= 1);
    }
    $search = api('Filter status', 200, 'GET', '/api/private/search.php?status=draft', null, $a);
    check('Status filter only drafts', count($search['data']['items']) === 1 && $search['data']['items'][0]['status'] === 'draft');
    api('Invalid status filter', 422, 'GET', '/api/private/search.php?status=bad', null, $a);
    $search = api('Search owner isolation', 200, 'GET', '/api/private/search.php?keyword=' . urlencode($run), null, $b);
    check('Search hides other owner', $search['data']['pagination']['total'] === 0);
    $search = api('Search SQL injection treated as text', 200, 'GET', '/api/private/search.php?keyword=' . urlencode("' OR 1=1 --"), null, $a);
    check('Search injection no rows', $search['data']['pagination']['total'] === 0);
    $search = api('Search wildcard literal', 200, 'GET', '/api/private/search.php?keyword=%25', null, $a);
    check('Search percent is not wildcard', $search['data']['pagination']['total'] === 0);
    foreach (['id', 'title', 'created_at', 'updated_at'] as $column) {
        foreach (['ASC', 'DESC'] as $order) {
            $sorted = api("Sort $column $order", 200, 'GET', "/api/private/sort.php?sort_by=$column&order=$order", null, $a);
            check("Sort ownership $column $order", count(array_filter($sorted['data']['items'], fn($item) => (int) $item['author_id'] !== $users['a']['id'])) === 0);
            if ($column === 'id') {
                check("Sort id ordering $order", array_column($sorted['data']['items'], 'id') === ($order === 'ASC' ? [$published, $draft] : [$draft, $published]));
            }
        }
    }
    api('Sort SQL injection blocked', 422, 'GET', '/api/private/sort.php?sort_by=' . urlencode('id; DROP TABLE news') . '&order=desc', null, $a);
    api('Sort order injection blocked', 422, 'GET', '/api/private/sort.php?sort_by=id&order=' . urlencode('desc; SELECT 1'), null, $a);
    api('Update wrong owner', 403, 'PUT', "/api/private/update.php?id=$published", ['title' => 'Blocked'], $b);
    api('Delete wrong owner', 403, 'DELETE', "/api/private/delete.php?id=$published", null, $b);
    api('Update missing record', 404, 'PUT', '/api/private/update.php?id=2147483647', ['title' => 'Missing'], $a);
    api('Delete missing record', 404, 'DELETE', '/api/private/delete.php?id=2147483647', null, $a);
    api('Empty update', 422, 'PUT', "/api/private/update.php?id=$published", (object) [], $a);
    $png = fixture('sample.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6W9sAAAAASUVORK5CYII='));
    $jpg = fixture('sample.jpg', base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsLEBYQERMUFRUVDA8XGBYUGBIUFRT/2wBDAQMEBAUEBQkFBQkUDQsNFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBT/wAARCAABAAEDAREAAhEBAxEB/8QAFAABAAAAAAAAAAAAAAAAAAAACf/EABQQAQAAAAAAAAAAAAAAAAAAAAD/xAAUAQEAAAAAAAAAAAAAAAAAAAAA/8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAwDAQACEQMRAD8APwD/2Q=='));
    $webp = fixture('sample.webp', base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA'));
    $pdf = fixture('sample.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n");
    $bad = fixture('evil.php', '<?php echo "unsafe";');
    $empty = fixture('empty.png', '');
    $big = fixture('large.pdf', "%PDF-1.4\n" . str_repeat('0', 5242881));
    foreach ([[$png, 'sample.png'], [$jpg, 'sample.jpg'], [$jpg, 'sample.jpeg'], [$webp, 'sample.webp'], [$pdf, 'sample.pdf']] as [$path, $filename]) {
        $uploaded = api('Upload ' . $filename, 201, 'POST', '/api/files/upload.php', ['file' => new CURLFile($path, 'application/octet-stream', $filename)], $a, false, true);
        $fileIds[] = (int) $uploaded['data']['id'];
        if ($filename === 'sample.png') {
            $image = $uploaded['data'];
        }
        if ($filename === 'sample.pdf') {
            $pdfData = $uploaded['data'];
        }
        check('Upload random safe name ' . $filename, preg_match('/^[a-f0-9]{32}\.(png|jpe?g|webp|pdf)$/', $uploaded['data']['file_name']) === 1);
    }
    api('Upload PHP blocked', 415, 'POST', '/api/files/upload.php', ['file' => new CURLFile($bad, 'image/png', 'evil.php')], $a, false, true);
    api('Spoofed extension blocked', 415, 'POST', '/api/files/upload.php', ['file' => new CURLFile($bad, 'image/png', 'fake.png')], $a, false, true);
    api('Empty file rejected', 422, 'POST', '/api/files/upload.php', ['file' => new CURLFile($empty, 'image/png', 'empty.png')], $a, false, true);
    api('Oversized file rejected', 413, 'POST', '/api/files/upload.php', ['file' => new CURLFile($big, 'application/pdf', 'large.pdf')], $a, false, true);
    api('Upload missing file field', 422, 'POST', '/api/files/upload.php', ['other' => 'test'], $a, false, true);
    api('Upload wrong content type', 415, 'POST', '/api/files/upload.php', ['file' => 'x'], $a);
    $response = http('GET', '/' . $image['file_path']);
    check('Uploaded image downloadable', $response['status'] === 200 && str_starts_with($response['type'], 'image/png'));
    api('File delete wrong owner', 403, 'DELETE', '/api/files/delete.php?id=' . $image['id'], null, $b);
    api('File delete missing record', 404, 'DELETE', '/api/files/delete.php?id=2147483647', null, $a);
    api('Use another owner image', 403, 'POST', '/api/private/create.php', $article + ['thumbnail' => $image['file_path']], $b);
    api('Reject PDF thumbnail', 422, 'PUT', "/api/private/update.php?id=$published", ['thumbnail' => $pdfData['file_path']], $a);
    api('Reject traversal thumbnail', 422, 'PUT', "/api/private/update.php?id=$published", ['thumbnail' => '../.env'], $a);
    $updated = api('Update all supported news fields', 200, 'PUT', "/api/private/update.php?id=$published", [
        'title' => "$run Đã cập nhật", 'description' => 'Mô tả mới', 'content' => 'Nội dung mới',
        'thumbnail' => $image['file_path'], 'status' => 'draft',
    ], $a);
    check('Updated fields persisted', $updated['data']['status'] === 'draft' && $updated['data']['thumbnail'] === $image['file_path'] && $updated['data']['content'] === 'Nội dung mới');
    api('Updated draft hidden', 404, 'GET', "/api/public/news-detail.php?id=$published");
    api('Cannot delete in-use file', 409, 'DELETE', '/api/files/delete.php?id=' . $image['id'], null, $a);
    api('Unlink thumbnail and publish', 200, 'PUT', "/api/private/update.php?id=$published", ['thumbnail' => null, 'status' => 'published'], $a);
    api('Published after update', 200, 'GET', "/api/public/news-detail.php?id=$published");
    // Kiểm tra phòng chống path traversal bằng bản ghi chỉ thuộc tài khoản thử nghiệm.
    $unsafeName = $pdfData['file_name'];
    $statement = $pdo->prepare('UPDATE files SET file_name = ?, file_path = ? WHERE id = ? AND uploaded_by = ?');
    $statement->execute(['../.env', '../.env', $pdfData['id'], $users['a']['id']]);
    api('Database traversal path blocked', 403, 'DELETE', '/api/files/delete.php?id=' . $pdfData['id'], null, $a);
    $statement->execute([$unsafeName, $pdfData['file_path'], $pdfData['id'], $users['a']['id']]);
    check('Protected .env still exists', is_file(BASE_PATH . '/.env'));
    foreach ($fileIds as $id) {
        $statement = $pdo->prepare('SELECT file_path FROM files WHERE id = ?');
        $statement->execute([$id]);
        $filePath = $statement->fetchColumn();
        api("Delete file $id", 200, 'DELETE', "/api/files/delete.php?id=$id", null, $a);
        check("Physical file removed $id", !is_file(BASE_PATH . '/' . $filePath));
    }
    foreach ($newsIds as $id) {
        api("Delete news $id", 200, 'DELETE', "/api/private/delete.php?id=$id", null, $a);
        api("Deleted news not found $id", 404, 'GET', "/api/public/news-detail.php?id=$id");
    }
    foreach (['/.env', '/.git/config', '/api/config/database.php', '/api/helpers/env.php',
        '/api/models/User.php', '/api/middleware/auth.php', '/api/bootstrap.php',
        '/backend/config/config.php', '/backend/config/test.php', '/database/migration.sql', '/uploads/.htaccess'] as $path) {
        api('HTTP blocked ' . $path, 403, 'GET', $path);
    }
    api('Unknown API JSON 404', 404, 'GET', '/api/does-not-exist.php');
    $canary = BASE_PATH . '/uploads/' . bin2hex(random_bytes(16)) . '.php';
    file_put_contents($canary, '<?php echo "EXECUTED_UNSAFE_CANARY";');
    $tempFiles[] = $canary;
    $response = http('GET', '/uploads/' . basename($canary));
    check('PHP execution and source blocked in uploads', $response['status'] === 403 && !str_contains($response['body'], 'EXECUTED_UNSAFE_CANARY'));
    $response = http('GET', '/api/public/news.php');
    check('No SQL or secrets in response', !str_contains($response['body'], 'token_hash') && !str_contains($response['body'], 'password'));
    api('Logout current token', 200, 'POST', '/api/auth/logout.php', null, $a);
    api('Revoked token rejected', 401, 'GET', '/api/private/search.php', null, $a);
    api('Logout repeated rejected', 401, 'POST', '/api/auth/logout.php', null, $a);
    api('Logout user b', 200, 'POST', '/api/auth/logout.php', null, $b);
} catch (Throwable $error) {
    echo 'TEST ERROR: ' . $error->getMessage() . PHP_EOL;
    $results[] = ['test' => 'Test suite completed', 'passed' => false, 'details' => $error->getMessage()];
} finally {
    // Chỉ dọn dữ liệu do lần kiểm thử này tạo, không reset ID và không TRUNCATE.
    foreach ($users as $user) {
        $statement = $pdo->prepare('SELECT file_name FROM files WHERE uploaded_by = ?');
        $statement->execute([$user['id']]);
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $name) {
            if (preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp|pdf)$/D', $name) && is_file(UPLOAD_PATH . '/' . $name)) {
                unlink(UPLOAD_PATH . '/' . $name);
            }
        }
        foreach (['news' => 'author_id', 'files' => 'uploaded_by', 'access_tokens' => 'user_id'] as $table => $column) {
            $statement = $pdo->prepare("DELETE FROM $table WHERE $column = ?");
            $statement->execute([$user['id']]);
        }
        $statement = $pdo->prepare('DELETE FROM users WHERE id = ? AND email = ?');
        $statement->execute([$user['id'], $user['email']]);
    }
    foreach ($tempFiles as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    $final = [];
    foreach (array_keys($initial) as $table) {
        $final[$table] = (int) $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    }
    $results[] = ['test' => 'Database row counts restored after cleanup', 'passed' => $initial === $final,
        'details' => json_encode(['before' => $initial, 'after' => $final])];
    file_put_contents(__DIR__ . '/test-results.json', json_encode([
        'tested_at' => date(DATE_ATOM), 'url' => $base, 'results' => $results,
        'database_before' => $initial, 'database_after' => $final,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
$failed = count(array_filter($results, fn($result) => !$result['passed']));
echo 'TOTAL ' . count($results) . '; FAILED ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
