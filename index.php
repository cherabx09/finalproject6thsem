<?php
require_once 'config/config.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = parse_url(APP_URL, PHP_URL_PATH) ?: '';
if ($base && $base !== '/' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base)) ?: '/';
}
$path = '/' . trim($path, '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$page = $_GET['page'] ?? null;

function include_page(string $file, string $fallback): void {
    if (file_exists($file)) {
        include $file;
        return;
    }
    echo $fallback;
}

function json_error(Throwable $e, int $status = 500): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    exit;
}

try {
    if ($method === 'POST' && ($path === '/api/inquiry' || $page === 'inquiry')) {
        (new ApiController())->submitInquiry();
    }

    if ($method === 'POST' && ($path === '/api/newsletter' || $page === 'newsletter')) {
        (new ApiController())->subscribe();
    }

    if ($method === 'GET' && $path === '/api/properties') {
        (new ApiController())->getProperties();
    }

    if ($method === 'GET' && $path === '/api/settings') {
        (new ApiController())->getPublicSettings();
    }
} catch (Throwable $e) {
    json_error($e, 500);
}

if ($page === null) {
    $page = match ($path) {
        '/', '/home' => 'home',
        '/admin', '/admin/dashboard', '/admin/login' => 'admin',
        default => trim($path, '/'),
    };
}

switch($page){

    case 'home':
        include_page('index.html', 'Frontend Working');
        break;

    case 'admin':
        include_page('dashboard.html', 'Admin Panel Working');
        break;

    default:
        http_response_code(404);
        echo '404 Page Not Found';
}
