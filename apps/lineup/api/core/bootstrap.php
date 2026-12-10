<?php
declare(strict_types=1);

/**
 * API BOOTSTRAP
 * Loads the existing application infrastructure.
 */

define('API_ROOT', dirname(__DIR__));

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
