<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
$privateDirectory = dirname(__DIR__) . '/joam-private';
define('APP_PRIVATE', is_file($privateDirectory . '/config.php') ? $privateDirectory : __DIR__);
if (!is_file(APP_PRIVATE . '/config.php')) {
    http_response_code(503);
    exit('JOAM Collection is temporarily unavailable.');
}
require_once APP_PRIVATE . '/config.php';
