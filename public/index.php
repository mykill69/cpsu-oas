<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

/*
| When the project folder sits in the web root and its root .htaccess passes requests into
| public/ (https://is.cpsu.edu.ph/cpsu-oas/login -> /cpsu-oas/public/index.php), tell Laravel
| its address is /cpsu-oas, not /cpsu-oas/public, so routes and links don't include "public".
*/
$script = $_SERVER['SCRIPT_NAME'] ?? '';
if (str_ends_with($script, '/public/index.php') && is_file(__DIR__ . '/../.htaccess')) {
    $base = substr($script, 0, -strlen('/public/index.php'));   // e.g. /cpsu-oas
    $uri = $_SERVER['REQUEST_URI'] ?? '/';

    if (str_starts_with($uri, $base . '/public/') || strtok($uri, '?') === $base . '/public') {
        // Old "/cpsu-oas/public/..." address: send GET visits to the clean one, so links and
        // Google sign-in callbacks are always built without "public".
        if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            header('Location: ' . $base . '/' . ltrim(substr($uri, strlen($base . '/public')), '/'), true, 302);
            exit;
        }
    } else {
        $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $base . '/index.php';
    }
}
unset($script, $base, $uri);

/*
|--------------------------------------------------------------------------
| Check If The Application Is Under Maintenance
|--------------------------------------------------------------------------
|
| If the application is in maintenance / demo mode via the "down" command
| we will load this file so that any pre-rendered content can be shown
| instead of starting the framework, which could cause an exception.
|
*/

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| this application. We just need to utilize it! We'll simply require it
| into the script here so we don't need to manually load our classes.
|
*/

require __DIR__.'/../vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Run The Application
|--------------------------------------------------------------------------
|
| Once we have the application, we can handle the incoming request using
| the application's HTTP kernel. Then, we will send the response back
| to this client's browser, allowing them to enjoy our application.
|
*/

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
