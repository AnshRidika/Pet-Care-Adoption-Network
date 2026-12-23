<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

send_security_headers();

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

set_exception_handler(static function (Throwable $e): void {
    error_log('[PetCare] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (APP_DEBUG) {
        echo '<pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
    } else {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Error</title></head>'
            . '<body style="font-family:Segoe UI,sans-serif;text-align:center;padding:60px;">'
            . '<h1>Something went wrong</h1><p>Please try again later.</p>'
            . '<p><a href="' . e(url('home')) . '">Return Home</a></p></body></html>';
    }
    exit;
});

Session::start();
$pdo = require APP_ROOT . '/config/database.php';

if (!Session::checkTimeout()) {
    // Session expired; flash set inside Session::checkTimeout()
}
if (!Auth::check()) {
    Auth::attemptRememberLogin($pdo);
}
Auth::refreshActiveUser($pdo);

$routes = require APP_ROOT . '/config/routes.php';
$page = trim((string)($_GET['page'] ?? 'home'));

$router = new Router($pdo, $routes);
$router->dispatch($page);
