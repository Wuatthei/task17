<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');

define('BASE_PATH', dirname(__DIR__, 2));
define('APP_NAME', env('APP_NAME', 'Task17'));
define('APP_URL', rtrim(env('APP_URL', 'http://localhost:9000/task17'), '/'));
define('API_URL', APP_URL . '/api');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('MAX_FILE_SIZE', min(5242880, max(1, (int) env('MAX_FILE_SIZE', '5242880'))));
define('TOKEN_EXPIRE', max(1, (int) env('TOKEN_EXPIRE', '86400')));
define('DEFAULT_PAGE_SIZE', 10);
define('ALLOWED_FILE_TYPES', [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'pdf' => 'application/pdf',
]);
date_default_timezone_set('UTC');
