<?php
/**
 * =============================================================================
<<<<<<< HEAD
 * FILE:      config/lineup/bootstrap.php          (COMPATIBILITY SHIM)
 * DEPLOYED:  /home/ngrinsell/public_html/crovenlabs.com/config/lineup/bootstrap.php
 *
 * PURPOSE:   Lets existing lineup pages that still require THIS path keep
 *            working. It only identifies the app and hands off to the shared
 *            bootstrap at config/bootstrap.php. No logic lives here.
 *
 * RETIRE:    Once every lineup page starts with
 *                define('APP_NAME', 'lineup');
 *                require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
 *            delete this file.
=======
 * FILE:     config/lineup/bootstrap.php
 * PURPOSE:  Single entry for startup. Every page in apps/lineup/public does
 *           ONE thing first:
 *               require_once dirname(__DIR__, 3) . '/config/lineup/bootstrap.php';
 * DOES:     [BOOT-1] defines paths  [BOOT-2] loads config
 *           [BOOT-3] loads database credentials  [BOOT-4] sets error mode
 *           [BOOT-5] loads shared code
>>>>>>> parent of f235223 (universal configs)
 * =============================================================================
 */
declare(strict_types=1);

<<<<<<< HEAD
defined('APP_NAME') || define('APP_NAME', 'lineup');
require_once dirname(__DIR__) . '/bootstrap.php';
=======
// [BOOT-1] Paths -------------------------------------------------------------
define('CONFIG_DIR', __DIR__);                                    // .../crovenlabs.com/config/lineup
define('APP_DIR',    CONFIG_DIR);                                 // kept for backward compatibility
define('SITE_ROOT',  dirname(__DIR__, 2));                        // .../crovenlabs.com
define('APP_ROOT',   SITE_ROOT . '/apps/lineup');                 // website project folder
define('TPL_DIR',    APP_ROOT . '/templates');

// [BOOT-2] Config ------------------------------------------------------------
$configFile = CONFIG_DIR . '/lineup_config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing lineup_config.php in config/lineup.');
}
$GLOBALS['config'] = require $configFile;

// [BOOT-3] Database credentials ----------------------------------------------
// Same credentials file the main site bootstrap uses: <SITE_ROOT>/db/db_hosted.php
// (SITE_ROOT, not APP_ROOT: here APP_ROOT points at apps/lineup.)
define('DB_HOSTED_FILE', SITE_ROOT . '/db/db_hosted.php');

if (!file_exists(DB_HOSTED_FILE)) {
    die('Configuration error: credentials file not found at expected path.');
}
require_once DB_HOSTED_FILE;

// [BOOT-4] Error mode --------------------------------------------------------
if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// [BOOT-5] Shared code -------------------------------------------------------
// Credentials are already loaded above, so db.php can use them immediately.
require_once CONFIG_DIR . '/helpers.php';
// require_once CONFIG_DIR . '/db.php';
require_once CONFIG_DIR . '/selector_repo.php';

// modules/registry.php: use whichever location it actually lives in
$registryCandidates = [
    CONFIG_DIR . '/modules/registry.php',          // moved with the config files
    APP_ROOT   . '/app/modules/registry.php',      // still inside the website project
];
foreach ($registryCandidates as $registryFile) {
    if (is_file($registryFile)) {
        require_once $registryFile;
        break;
    }
}
unset($registryCandidates, $registryFile);
>>>>>>> parent of f235223 (universal configs)
