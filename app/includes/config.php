<?php
// includes/config.php
define('DB_HOST',    'localhost');
define('DB_NAME',    'task_management_db');   // your existing database
define('DB_USER',    'root');                  // WampServer default
define('DB_PASS',    '');                      // WampServer default (empty)
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'TaskMaster');
define('APP_URL',  'http://localhost/taskmaster');  // folder name inside www/

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}
