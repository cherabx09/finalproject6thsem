<?php
declare(strict_types=1);

define('APP_NAME', 'Status Residency');
define('APP_ENV', getenv('APP_ENV') ?: 'development');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
$basePath = rtrim($scriptDir === '/' ? '' : $scriptDir, '/');
define('APP_URL', getenv('APP_URL') ?: (($https ? 'https' : 'http') . '://' . $host . $basePath));

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'status_residency');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

define('SESSION_NAME', 'status_residency_session');
define('SESSION_LIFETIME', 60 * 60 * 24);
define('CSRF_TOKEN_NAME', '_csrf');
define('REMEMBER_LIFETIME', 60 * 60 * 24 * 30);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION', 15 * 60);
define('RATE_LIMIT_REQUESTS', 120);
define('RATE_LIMIT_WINDOW', 60);
define('RECORDS_PER_PAGE', 10);
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('CORE_PATH', ROOT_PATH . 'core' . DIRECTORY_SEPARATOR);
define('MODELS_PATH', ROOT_PATH . 'models' . DIRECTORY_SEPARATOR);
define('VIEWS_PATH', ROOT_PATH . 'views' . DIRECTORY_SEPARATOR);
define('CONTROLLERS_PATH', ROOT_PATH . 'controllers' . DIRECTORY_SEPARATOR);
define('STORAGE_PATH', ROOT_PATH . 'storage' . DIRECTORY_SEPARATOR);
define('LOGS_PATH', STORAGE_PATH . 'logs' . DIRECTORY_SEPARATOR);
define('UPLOADS_PATH', ROOT_PATH . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOADS_URL', APP_URL . '/public/uploads');

foreach ([STORAGE_PATH, LOGS_PATH, UPLOADS_PATH] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

require_once CORE_PATH . 'core.php';
require_once CORE_PATH . 'Database.php';
require_once CORE_PATH . 'Controllers.php';
require_once MODELS_PATH . 'Models.php';
