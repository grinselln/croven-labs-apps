<?php
/**a
 * =============================================================================
 * FILE:      config/bootstrap.php            *** THE ONE SHARED BOOTSTRAP ***
 * DEPLOYED:  /home/ngrinsell/public_html/crovenlabs.com/config/bootstrap.php
 *
 * PURPOSE:   One startup file for EVERY app on this site. Fix or improve
 *            startup here once and all apps get it.
 *
 * HOW A PAGE USES IT (first two lines of every page in apps/<app>/public/):
 *
 *     define('APP_NAME', 'lineup');      // <-- the only thing that changes per app
 *     require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
 *
 *   dirname(__DIR__, 3) from apps/<app>/public/ = the site root.
 *
 * SERVER MAP:
 *
 *   /home/ngrinsell/                                 <- HOME (outside web root)
 *       db_credentials.php                           <- shared secrets (putenv)   [BOOT-3]
 *       public_html/
 *           crovenlabs.com/                          <- SITE_ROOT
 *               config/                              <- SHARED_CONFIG_DIR
 *                   bootstrap.php                    <- THIS FILE (shared)
 *                   lineup/                          <- CONFIG_DIR when APP_NAME = lineup
 *                       lineup_config.php            <- app settings, reads getenv()  [BOOT-4]
 *                       helpers.php, db.php, ...     <- app code, listed in config 'load' [BOOT-6]
 *                       modules/registry.php         <- optional                      [BOOT-6]
 *                   <otherapp>/
 *                       <otherapp>_config.php  ...
 *               apps/
 *                   lineup/                          <- APP_ROOT
 *                       public/  templates/  app/modules/registry.php
 *
 * WHAT IS SHARED vs PER-APP:
 *   Shared (this file)  : paths, credentials lookup, error mode, validation, loading order
 *   Per-app (config/<app>/): <app>_config.php, plus whatever files it lists in 'load'
 *
 * CONSTANTS PROVIDED TO YOUR CODE:
 *   APP_NAME          "lineup"                          (set by the page)
 *   SITE_ROOT         .../crovenlabs.com
 *   SHARED_CONFIG_DIR .../crovenlabs.com/config
 *   CONFIG_DIR        .../crovenlabs.com/config/lineup  (per-app; same meaning as before)
 *   APP_DIR           legacy alias of CONFIG_DIR
 *   APP_ROOT          .../crovenlabs.com/apps/lineup
 *   TPL_DIR           .../apps/lineup/templates
 *   DB_CREDENTIALS_FILE
 *
 * SECTIONS:
 *   [BOOT-0] Settings         the only block with site-wide knobs
 *   [BOOT-1] Error safety     safe defaults before anything can fail
 *   [BOOT-2] Paths            APP_NAME check + constants
 *   [BOOT-3] Credentials      locate + load the shared secrets file
 *   [BOOT-4] Config           load config/<app>/<app>_config.php, validate keys
 *   [BOOT-5] Error mode       debug on/off from config
 *   [BOOT-6] App code         files named in config 'load', then optional registry
 *
 * ADDING A NEW APP:
 *   1. Create  apps/<newapp>/public/  and  config/<newapp>/<newapp>_config.php
 *   2. Start each page with:  define('APP_NAME', '<newapp>');  + the require above
 *   3. In <newapp>_config.php add:  'load' => ['helpers.php', 'db.php'],
 *      (files inside config/<newapp>/, loaded in that order)
 *   No edits to this file are needed.
 *
 * USING ONE COPY FOR MULTIPLE SITES (optional):
 *   Put this file somewhere neutral (e.g. /home/ngrinsell/shared/bootstrap.php)
 *   and have each site's pages also define the site before requiring it:
 *       define('SITE_ROOT', dirname(__DIR__, 3));
 *       define('APP_NAME',  'lineup');
 *       require_once '/home/ngrinsell/shared/bootstrap.php';
 *   Each site keeps its own config/<app>/ folder. Without SITE_ROOT defined,
 *   this file assumes it sits in <site>/config/.
 * =============================================================================
 */
declare(strict_types=1);

// =============================================================================
// [BOOT-0] SETTINGS  -- site-wide knobs (rarely changed)
// =============================================================================
$bootSettings = [
    // Folder names under SITE_ROOT.
    'config_subdir'        => 'config',   // SITE_ROOT/config/<app>/
    'apps_subdir'          => 'apps',     // SITE_ROOT/apps/<app>/

    // Shared secrets file (DB, OneDrive, B2 ...). Must live OUTSIDE public_html.
    'credentials_filename' => 'db_credentials.php',
    'credentials_fallback' => '/home/ngrinsell/db_credentials.php',  // '' to disable

    // Config keys that must be non-empty, as [section => [keys]].
    // Applies to every app. Remove a key here if an app has no database.
    'required_config'      => ['db' => ['name', 'user', 'pass']],

    // Files (inside config/<app>/) loaded when the app's config has no 'load' list.
    'default_load'         => ['helpers.php', 'db.php'],
];

// =============================================================================
// [BOOT-1] ERROR SAFETY  -- safe defaults until config says otherwise
// =============================================================================
// Hide errors from visitors, but always log them so startup failures are visible.
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Log the real reason, show visitors a generic message.
// (A closure, so it can't collide with function names in any app.)
$bootFail = static function (string $publicMessage, string $logMessage): void {
    error_log('[bootstrap:' . (defined('APP_NAME') ? APP_NAME : '?') . '] ' . $logMessage);
    http_response_code(500);
    exit($publicMessage);
};

// =============================================================================
// [BOOT-2] PATHS  -- APP_NAME comes from the page; everything else is derived
// =============================================================================
if (!defined('APP_NAME')) {
    $bootFail(
        'Configuration error: application not identified.',
        "APP_NAME not defined. The page must run define('APP_NAME', '<app>'); before requiring bootstrap."
    );
}
// Letters, digits, dash, underscore only (APP_NAME is used to build file paths).
if (!is_string(APP_NAME) || !preg_match('/^[A-Za-z0-9_-]+$/', APP_NAME)) {
    $bootFail('Configuration error: invalid application name.', 'Invalid APP_NAME.');
}

// Site root: a page may define it (multi-site shared copy); otherwise this file
// is assumed to sit in <site>/config/, so the site root is one level up.
if (!defined('SITE_ROOT')) {
    define('SITE_ROOT', dirname(__DIR__));
}

define('SHARED_CONFIG_DIR', SITE_ROOT . '/' . $bootSettings['config_subdir']);
define('CONFIG_DIR',        SHARED_CONFIG_DIR . '/' . APP_NAME);    // per-app config folder
define('APP_DIR',           CONFIG_DIR);                            // legacy alias; remove when unused
define('APP_ROOT',          SITE_ROOT . '/' . $bootSettings['apps_subdir'] . '/' . APP_NAME);
define('TPL_DIR',           APP_ROOT . '/templates');

foreach (['CONFIG_DIR' => CONFIG_DIR, 'APP_ROOT' => APP_ROOT] as $label => $dir) {
    if (!is_dir($dir)) {
        $bootFail(
            'Configuration error: application folder not found.',
            "$label does not exist: $dir (APP_NAME must match both config/<app> and apps/<app>)"
        );
    }
}
unset($label, $dir);

// =============================================================================
// [BOOT-3] CREDENTIALS  -- find and load the shared secrets file
// =============================================================================
// The file calls putenv() for each secret; <app>_config.php reads them with
// getenv() in [BOOT-4]. First readable candidate wins:
//   1. CREDENTIALS_FILE environment variable (per-site / per-app override)
//   2. HOME folder = two levels above SITE_ROOT
//        /home/ngrinsell/public_html/crovenlabs.com  ->  /home/ngrinsell
//      (dirname(SITE_ROOT) alone would be public_html, which is web-accessible)
//   3. Absolute fallback from [BOOT-0]
$credentialCandidates = array_unique(array_filter([
    getenv('CREDENTIALS_FILE') ?: null,
    dirname(SITE_ROOT, 2) . '/' . $bootSettings['credentials_filename'],
    $bootSettings['credentials_fallback'] ?: null,
]));

$credentialsFile = null;
foreach ($credentialCandidates as $candidate) {
    if (is_file($candidate) && is_readable($candidate)) {
        $credentialsFile = $candidate;
        break;
    }
}
if ($credentialsFile === null) {
    $bootFail(
        'Configuration error: credentials file not found.',
        'No readable credentials file. Tried: ' . implode(', ', $credentialCandidates)
    );
}

define('DB_CREDENTIALS_FILE', $credentialsFile);
require_once DB_CREDENTIALS_FILE;
unset($credentialCandidates, $credentialsFile, $candidate);

// =============================================================================
// [BOOT-4] CONFIG  -- load config/<app>/<app>_config.php and validate
// =============================================================================
// <app>_config.php returns an array built from getenv(). Keys this file uses:
//   'debug' => bool                  [BOOT-5]
//   'load'  => ['helpers.php', ...]  [BOOT-6] files in config/<app>/, in order
// To add a mandatory setting: read it in <app>_config.php and list it in
// 'required_config' ([BOOT-0]) so a missing value fails early with a log entry.
$configFile = CONFIG_DIR . '/' . APP_NAME . '_config.php';
if (!is_file($configFile)) {
    $bootFail(
        'Configuration error: application config missing.',
        'Missing config file: ' . $configFile
    );
}
$GLOBALS['config'] = require $configFile;
unset($configFile);

if (!is_array($GLOBALS['config'])) {
    $bootFail(
        'Configuration error: application config invalid.',
        APP_NAME . '_config.php must return an array.'
    );
}

foreach ($bootSettings['required_config'] as $section => $keys) {
    foreach ($keys as $key) {
        $value = $GLOBALS['config'][$section][$key] ?? '';
        if ($value === '' || $value === false || $value === null) {
            $bootFail(
                'Configuration error: required settings missing.',
                "Config value [$section][$key] is empty. Check the credentials file "
                . 'and that putenv() is enabled on this host.'
            );
        }
    }
}
unset($section, $keys, $key, $value);

// =============================================================================
// [BOOT-5] ERROR MODE  -- driven by config['debug']
// =============================================================================
// true  -> errors shown in the browser (development only)
// false -> hidden from visitors, still logged
if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
}

// =============================================================================
// [BOOT-6] APP CODE  -- config and credentials are already loaded
// =============================================================================
// Files come from config['load'] (or 'default_load' in [BOOT-0]); order matters.
// Names are relative to config/<app>/ and may include subfolders.
$loadList = $GLOBALS['config']['load'] ?? $bootSettings['default_load'];
if (!is_array($loadList)) {
    $bootFail('Configuration error: invalid load list.', "config['load'] must be an array.");
}

foreach ($loadList as $loadFile) {
    if (!is_string($loadFile)
        || !preg_match('#^[A-Za-z0-9_/-]+\.php$#', $loadFile)
        || str_contains($loadFile, '..')) {
        $bootFail('Configuration error: invalid application file.', 'Bad entry in load list.');
    }
    $loadPath = CONFIG_DIR . '/' . $loadFile;
    if (!is_file($loadPath)) {
        $bootFail(
            'Configuration error: a required application file is missing.',
            'Missing file listed in load: ' . $loadPath
        );
    }
    require_once $loadPath;
}

// modules/registry.php is optional and may live in either place; first match wins.
$registryCandidates = [
    CONFIG_DIR . '/modules/registry.php',       // moved with the config files
    APP_ROOT   . '/app/modules/registry.php',   // still inside the app project
];
$registryLoaded = false;
foreach ($registryCandidates as $registryFile) {
    if (is_file($registryFile)) {
        require_once $registryFile;
        $registryLoaded = true;
        break;
    }
}
if (!$registryLoaded) {
    error_log('[bootstrap:' . APP_NAME . '] modules/registry.php not found in: '
        . implode(', ', $registryCandidates));
}

// Keep bootstrap-only variables out of page scope.
unset($bootSettings, $bootFail, $loadList, $loadFile, $loadPath,
      $registryCandidates, $registryFile, $registryLoaded);
