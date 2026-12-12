<?php
declare(strict_types=1);

/**
 * API BOOTSTRAP
 * Loads the existing application infrastructure.
 */

define('API_ROOT', dirname(__DIR__));

require_once dirname(__DIR__, 4) . '/config/lineup/bootstrap.php';
