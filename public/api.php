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
    error_log('[PetCare API] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $msg = APP_DEBUG ? $e->getMessage() : 'Internal server error.';
    Response::json(false, [], $msg, [], 500);
});

Session::start();
$pdo = require APP_ROOT . '/config/database.php';

Session::checkTimeout();
if (!Auth::check()) {
    Auth::attemptRememberLogin($pdo);
}
Auth::refreshActiveUser($pdo);

$routes = require APP_ROOT . '/config/api_routes.php';
$action = trim((string)($_GET['action'] ?? ''));

$apiRouter = new ApiRouter($pdo, $routes);
$apiRouter->dispatch($action);
