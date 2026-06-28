<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

$sessionPath = BASE_PATH . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
if (! is_dir($sessionPath) && ! mkdir($sessionPath, 0775, true) && ! is_dir($sessionPath)) {
    http_response_code(500);
    exit('Session directory could not be created.');
}

if (! is_writable($sessionPath)) {
    http_response_code(500);
    exit('Session directory is not writable.');
}

ini_set('session.save_handler', 'files');
ini_set('session.save_path', $sessionPath);
ini_set('session.use_strict_mode', '1');

session_start();

require BASE_PATH . '/app/Core/bootstrap.php';