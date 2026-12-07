<?php
require_once __DIR__.'/environment.php';
if (!defined('HIREME_MAGIC_BOX_INTERNAL')) define('HIREME_MAGIC_BOX_INTERNAL',true);
if (is_file(__DIR__.'/magic-box-private.php')) require_once __DIR__.'/magic-box-private.php';
if (is_file(__DIR__.'/database-connect.php')) {
    require_once __DIR__.'/database-connect.php';
} elseif (!function_exists('hiremeDatabaseConnect')) {
    // Older production installs keep their PDO connection in the admin config.
    function hiremeDatabaseConnect(): PDO {
        global $pdo;
        if ($pdo instanceof PDO) return $pdo;
        require __DIR__.'/../admin/config/db.php';
        if (!($pdo instanceof PDO)) throw new RuntimeException('Existing HireMe database unavailable');
        return $pdo;
    }
}
