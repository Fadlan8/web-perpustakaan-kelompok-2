<?php

declare(strict_types=1);

use App\Core\Request;

$app = require dirname(__DIR__) . '/bootstrap/app.php';
$request = Request::fromGlobals();
$response = $app->handle($request);
$response->send();
