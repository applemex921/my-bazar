<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// When the whole folder sits in htdocs and .htaccess sends visitors here, "public" is not part of the address.
$script = $_SERVER['SCRIPT_NAME'] ?? '';
if (str_ends_with($script, '/public/index.php')) {
    $folder = substr($script, 0, -strlen('/public/index.php'));
    if (! str_starts_with(rawurldecode($_SERVER['REQUEST_URI'] ?? ''), $folder.'/public')) {
        $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $folder.'/index.php';
    }
}
unset($script, $folder);

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// On a new hosting, or after new files came in, the shop prepares itself.
require __DIR__.'/../bootstrap/first-run.php';
ShopFirstRun::check(dirname(__DIR__));

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
