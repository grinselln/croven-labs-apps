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
 * DOES:     [BOOT-1] defines paths
 *           [BOOT-2] loads the shared credentials file (putenv values)
 *           [BOOT-3] loads config (reads those values via getenv)
 *           [BOOT-4] sets error mode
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

// [BOOT-2] Shared credentials file -------------------------------------------
// ONE file holds every secret (DB, OneDrive, B2). Edit the candidate list below
// if your file lives somewhere else. The first one that exists is used.
// Optional: set the CREDENTIALS_FILE environment variable to override.
$credentialCandidates = array_filter([
    getenv('CREDENTIALS_FILE') ?: null,
    dirname(SITE_ROOT) . '/db_credentials.php',   // one level above the site folder
    '/home/ngrinsell/db_credentials.php',         // absolute home path
]);

$credentialsFile = null;
foreach ($credentialCandidates as $candidate) {
    if (is_file($candidate)) {
        $credentialsFile = $candidate;
        break;
    }
}

if ($credentialsFile === null) {
    http_response_code(500);
    exit('Configuration error: credentials file not found at expected path.');
}

define('DB_CREDENTIALS_FILE', $credentialsFile);
require_once DB_CREDENTIALS_FILE;
unset($credentialCandidates, $credentialsFile, $candidate);

// [BOOT-3] Config ------------------------------------------------------------
// lineup_config.php reads the values set above with getenv().
$configFile = CONFIG_DIR . '/lineup_config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Missing lineup_config.php in config/lineup.');
}
$GLOBALS['config'] = require $configFile;
unset($configFile);

// Fail early with a clear message if the credentials file did not supply values
// (for example when putenv() is disabled on the host).
foreach (['name', 'user', 'pass'] as $requiredKey) {
    $value = $GLOBALS['config']['db'][$requiredKey] ?? '';
    if ($value === '' || $value === false) {
        http_response_code(500);
        exit('Configuration error: database settings missing. Check the credentials file and that putenv() is enabled.');
    }
}
unset($requiredKey, $value);

// [BOOT-4] Error mode --------------------------------------------------------
if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// [BOOT-5] Shared code -------------------------------------------------------
// Config and credentials are already loaded, so db.php can use them immediately.
require_once CONFIG_DIR . '/helpers.php';
require_once CONFIG_DIR . '/db.php';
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
