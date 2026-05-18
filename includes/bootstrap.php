<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Security.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/../models/BaseModel.php';
require_once __DIR__ . '/../models/SiteModel.php';
require_once __DIR__ . '/../controllers/FrontendController.php';
require_once __DIR__ . '/../controllers/AdminController.php';
require_once __DIR__ . '/../controllers/ApiController.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('status_residency_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    error_log(sprintf("[%s] %s in %s:%d\n", date('c'), $message, $file, $line), 3, LOG_PATH . '/php-errors.log');
    if (env('APP_DEBUG', 'false') === 'true') {
        throw new ErrorException($message, 0, $severity, $file, $line);
    }
    return true;
});
