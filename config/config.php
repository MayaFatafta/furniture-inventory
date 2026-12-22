<?php
// Database connection. These defaults match a fresh XAMPP install (user root, no password).
// Environment variables override them, which is how the automated tests run.
return [
    'db_host' => getenv('FIS_DB_HOST') ?: '127.0.0.1',
    'db_port' => getenv('FIS_DB_PORT') ?: '3306',
    'db_name' => getenv('FIS_DB_NAME') ?: 'furniture_inventory',
    'db_user' => getenv('FIS_DB_USER') ?: 'root',
    'db_pass' => getenv('FIS_DB_PASS') !== false ? getenv('FIS_DB_PASS') : '',
];
