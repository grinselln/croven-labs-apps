<?php
/**
 * =============================================================================
 * FILE:     app/bootstrap.php
 * PURPOSE:  Single entry for startup. Every page does ONE thing first:
 *               require __DIR__ . '/../app/bootstrap.php';
 * DOES:     [BOOT-1] defines paths  [BOOT-2] loads config
 *           [BOOT-3] sets error mode  [BOOT-4] loads shared code
 * =============================================================================
 */
declare(strict_types=1);

// [BOOT-1] Paths -------------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));          // project folder (above /public)
define('APP_DIR',  APP_ROOT . '/app');
define('TPL_DIR',  APP_ROOT . '/templates');

// [BOOT-2] Config ------------------------------------------------------------
$configFile = APP_DIR . '/lineup_config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing app/config.php. Copy app/config.sample.php to app/config.php.');
}
$GLOBALS['config'] = require $configFile;

// [BOOT-3] Error mode --------------------------------------------------------
if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// [BOOT-4] Shared code -------------------------------------------------------
require_once APP_DIR . '/helpers.php';
require_once APP_DIR . '/db.php';
require_once APP_DIR . '/selector_repo.php';
require_once APP_DIR . '/modules/registry.php';
