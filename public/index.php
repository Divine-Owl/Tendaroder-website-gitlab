<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// The app root: merged-root hosting (cPanel docroot = app root) puts
// bootstrap/ beside this file; classic hosting keeps it one level up.
$base = is_dir(__DIR__.'/bootstrap') ? __DIR__ : __DIR__.'/..';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $base.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

// Merged-root layout: docroot IS the app root, so public_path() must
// resolve to the root too (assets + inline file reads like img/logo.svg).
if ($base === __DIR__) {
    $app->usePublicPath(__DIR__);
}

$app->handleRequest(Request::capture());
