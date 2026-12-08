<?php
declare(strict_types=1);
session_start();
header('Content-Type: text/html; charset=UTF-8');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
require_once __DIR__ . '/../app/Core/Auth.php';
require_once __DIR__ . '/../app/Core/Controller.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = '/dentron/public';
$path = str_starts_with($uri, $base) ? substr($uri, strlen($base)) : $uri;
$path = preg_replace('#^/index\.php#', '', $path);
$path = '/' . trim($path, '/');

if ($path === '/api' || str_starts_with($path, '/api/')) {
    header('Content-Type: application/json');
    require_once __DIR__ . '/api.php';
    exit;
}

$publicRoutes = ['/login', '/forgot-password', '/reset-password'];
if (!Auth::check() && !in_array($path, $publicRoutes, true)) {
    header('Location: ' . url('/login'));
    exit;
}

switch ($path) {
    case '/login':
        require_once __DIR__ . '/../app/Controllers/AuthController.php';
        (new AuthController())->login();
        break;
    case '/logout':
        Auth::logout();
        header('Location: ' . url('/login'));
        break;
    case '/forgot-password':
        require_once __DIR__ . '/../app/Controllers/AuthController.php';
        (new AuthController())->forgot();
        break;
    case '/reset-password':
        require_once __DIR__ . '/../app/Controllers/AuthController.php';
        (new AuthController())->reset();
        break;
    default:
        require_once __DIR__ . '/../app/Controllers/DashboardController.php';
        (new DashboardController())->dispatch($path);
}
