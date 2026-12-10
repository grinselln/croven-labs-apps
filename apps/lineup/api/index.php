<?php
declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/modules/lineups/routes.php';

$router = new Router();

// Health check
$router->get('/v1/health', function (array $params): never {
    Response::success([
        'message' => 'API is operational'
    ]);
});

// Register API modules
registerLineupsRoutes($router);

// Determine API URL base path.
$basePath = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
) . '/api';

// Dispatch request
$router->dispatch($basePath);
