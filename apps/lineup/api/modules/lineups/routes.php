<?php
declare(strict_types=1);

/**
 * =============================================================================
 * FILE:     routes.php
 * PURPOSE:  Register Lineups API routes and dependencies.
 * =============================================================================
 */

require_once __DIR__ . '/FestivalConfigRepository.php';
require_once __DIR__ . '/FestivalConfigService.php';
require_once __DIR__ . '/FestivalConfigController.php';

function registerLineupsRoutes(Router $router): void
{
    // Dependencies
    $repository = new FestivalConfigRepository();
    $service = new FestivalConfigService($repository);
    $controller = new FestivalConfigController($service);

    // Festival configuration endpoints
    $router->get(
        '/v1/lineups/festivals/config',
        [$controller, 'index']
    );

    $router->get(
        '/v1/lineups/festivals/{id}/config',
        [$controller, 'show']
    );
}
