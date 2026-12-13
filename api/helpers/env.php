<?php
declare(strict_types=1);

// Chỉ đọc cấu hình một lần; không thực thi nội dung trong tệp .env.
function loadEnv(string $path): void
{
    static $loaded = [];
    if (isset($loaded[$path]) || !is_file($path)) {
        return;
    }
    $loaded[$path] = true;
    foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        if (!preg_match('/^([A-Z][A-Z0-9_]*)\s*=(.*)$/', $line, $matches)) {
            throw new RuntimeException('Cấu hình môi trường không hợp lệ.');
        }
        $value = trim($matches[2]);
        if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true)
            && substr($value, -1) === $value[0]) {
            $value = substr($value, 1, -1);
        }
        if (getenv($matches[1]) === false) {
            $_ENV[$matches[1]] = $value;
        }
    }
}

function env(string $key, ?string $default = null): ?string
{
    $systemValue = getenv($key);
    return $systemValue !== false ? $systemValue : ($_ENV[$key] ?? $default);
}
