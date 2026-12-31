<?php
declare(strict_types=1);

// Start the session and load shared code before handling a page.

define('APP_ROOT', dirname(__DIR__, 2));
date_default_timezone_set('UTC'); // stored timestamps are UTC (FR6)

ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_start();
}

spl_autoload_register(function (string $class): void {
    foreach (['app/core', 'app/models', 'app/controllers', 'lib'] as $dir) {
        $file = APP_ROOT . "/$dir/$class.php";
        if (is_file($file)) {
            require $file; return;
        }
    }
});

require APP_ROOT . '/app/core/helpers.php';
