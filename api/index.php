<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
requireMethod('GET');
respond(200, 'Task17 Backend API đang hoạt động.', ['name' => APP_NAME, 'api_url' => API_URL]);
