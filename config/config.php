<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('PUBLIC_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('VIEW_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'views');

if (PHP_SAPI === 'cli') {
    define('BASE_URL', '');
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    define('BASE_URL', ($scriptDir === '.' || $scriptDir === '/') ? '' : $scriptDir);
}

define('DB_HOST', getenv('PETCARE_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('PETCARE_DB_NAME') ?: 'pet_care_network');
define('DB_USER', getenv('PETCARE_DB_USER') ?: 'root');
define('DB_PASS', getenv('PETCARE_DB_PASS') !== false ? (string)getenv('PETCARE_DB_PASS') : '');

define('APP_DEBUG', getenv('PETCARE_DEBUG') === '1');

define('SESSION_TIMEOUT', 1800);
define('REMEMBER_DAYS', 30);
define('REMEMBER_COOKIE', 'remember_me');

define('MAX_IMAGE_BYTES', 2 * 1024 * 1024);
define('MAX_DOC_BYTES', 5 * 1024 * 1024);

date_default_timezone_set('Asia/Dhaka');
