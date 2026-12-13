<?php
/**
 * =============================================================================
 * FILE:      config/bootstrap.php            *** THE ONE SHARED BOOTSTRAP ***
 * DEPLOYED:  /home/ngrinsell/public_html/crovenlabs.com/config/bootstrap.php
 *
 * PURPOSE:   One startup file for EVERY app on this site. Fix or improve
 *            startup here once and all apps get it.
 *
 * CONFIG SOURCE:
 *   db_credentials.php (outside web root) is the single source of truth.
 *   It calls putenv() for each setting; this file reads them with getenv()
 *   and builds $GLOBALS['config']. There is NO <app>_config.php any more.
 *
 * HOW A PAGE USES IT:
 *
 *   Page in apps/<app>/public/   (3 levels below SITE_ROOT):
 *     define('APP_NAME', 'lineup');
 *     require_once dirname(__DIR__, 3) . '/config/bootstrap.php';
 *
 *   Page directly in apps/<app>/ (2 levels below SITE_ROOT), e.g. events:
 *     define('APP_NAME', 'events');
 *     require_once dirname(__DIR__, 2) . '/config/bootstrap.php';
 *
 * SERVER MAP:
 *
 *   /home/ngrinsell/                                 <- HOME (outside web root)
 *       db_credentials.php                           <- ALL settings (putenv)     [BOOT-3]
 *       public_html/
 *           crovenlabs.com/                          <- SITE_ROOT
 *               config/                              <- SHARED_CONFIG_DIR
 *                   bootstrap.php                    <- THIS FILE (shared)
 *                   lineup/                          <- CONFIG_DIR when APP_NAME = lineup
 *                       helpers.php, db.php, selector_repo.php, ...  <- [BOOT-6]
 *                       modules/registry.php         <- only for apps in 'registry_apps'
 *                   events/                          <- CONFIG_DIR when APP_NAME = events
 *                       helpers.php, db.php, auth_repo.php           <- [BOOT-6]
 *               apps/
 *                   lineup/                          <- APP_ROOT
 *                       public/  templates/  app/modules/registry.php
 *                   events/
 *
 * ENVIRONMENT VARIABLES READ (set with putenv() in db_credentials.php):
 *
 *   Required:  DB_NAME   (alias DB_DATABASE)
 *              DB_USER   (alias DB_USERNAME)
 *              DB_PASS   (alias DB_PASSWORD)
 *   Optional:  DB_HOST     default 127.0.0.1
 *              DB_PORT     default 3306
 *              DB_CHARSET  default utf8mb4
 *              APP_DEBUG   "1"/"true"/"on" shows errors in the browser
 *              APP_TITLE   display name for cfg('app_name'); default = ucfirst(APP_NAME)
 *              CREDENTIALS_FILE  (real environment variable, not in the file)
 *                                overrides where this file looks for credentials
 *
 *   Per-app overrides: any variable can be prefixed with the upper-cased app
 *   name, e.g. LINEUP_DB_NAME beats DB_NAME when APP_NAME is "lineup".
 *
 * CONSTANTS PROVIDED TO YOUR CODE:
 *   APP_NAME          "lineup"                          (set by the page)
 *   SITE_ROOT         .../crovenlabs.com
 *   SHARED_CONFIG_DIR .../crovenlabs.com/config
 *   CONFIG_DIR        .../crovenlabs.com/config/lineup  (app code folder)
 *   APP_DIR           legacy alias of CONFIG_DIR
 *   APP_ROOT          .../crovenlabs.com/apps/lineup
 *   TPL_DIR           .../apps/lineup/templates
 *   DB_CREDENTIALS_FILE
 *
 * CONFIG KEYS PROVIDED (read with cfg('...') from helpers.php):
 *   db.host db.port db.name db.user db.pass db.charset
 *   debug (bool), app_name (string), load (array)
 *
 * SECTIONS:
 *   [BOOT-0] Settings         the only block with site-wide knobs
 *   [BOOT-1] Error safety     safe defaults before anything can fail
 *   [BOOT-2] Paths            APP_NAME check + constants
 *   [BOOT-3] Credentials      locate + load the shared secrets file
 *   [BOOT-4] Config           build $GLOBALS['config'] from getenv(), validate
 *   [BOOT-5] Error mode       debug on/off
 *   [BOOT-6] App code         session (opt-in), load list files, optional registry
 *
 * ADDING A NEW APP:
 *   1. Create  apps/<newapp>/  and  config/<newapp>/  (with its code files)
 *   2. Start each page with:  define('APP_NAME', '<newapp>');  + the require above
 *      (use dirname(__DIR__, 3) from public/, dirname(__DIR__, 2) from the app root)
 *   3. Optionally add an 'app_load' entry for it in [BOOT-0].
 *   4. If it uses modules/registry.php, add its name to 'registry_apps' in [BOOT-0].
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

    // Shared secrets file. Must live OUTSIDE public_html.
    'credentials_filename' => 'db_credentials.php',
    'credentials_fallback' => '/home/ngrinsell/db_credentials.php',  // '' to disable

    // DB settings that must be non-empty after defaults are applied.
    // Remove entries here if an app has no database.
    'required_db'          => ['host', 'port', 'name', 'user', 'pass'],

    // Files (inside config/<app>/) loaded, in order, for any app without an
    // entry in 'app_load'. Order matters: helpers (cfg) -> db -> repos.
    'default_load'         => ['helpers.php', 'db.php'],

    // Per-app load lists. Overrides 'default_load' for that app.
    'app_load'             => [
        'lineup' => ['helpers.php', 'db.php', 'selector_repo.php'],
        'events' => ['helpers.php', 'db.php', 'auth_repo.php'],
    ],

    // Apps that use modules/registry.php. All other apps skip the lookup
    // entirely (no file search, no log line).
    'registry_apps'        => ['lineup'],

    // Apps that need PHP sessions (login). The bootstrap starts the session
    // for these, so their pages must NOT call session_start() themselves.
    'session_apps'         => ['events'],

    // Private session folder, created if missing. Relative to HOME (two levels
    // above SITE_ROOT), so it is OUTSIDE public_html:
    //   /home/ngrinsell/sessions/<app>/
    'session_dir'          => 'sessions',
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
define('CONFIG_DIR',        SHARED_CONFIG_DIR . '/' . APP_NAME);    // app code folder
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
// The file calls putenv() for each setting; [BOOT-4] reads them with getenv().
// First readable candidate wins:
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
// [BOOT-4] CONFIG  -- build $GLOBALS['config'] from getenv() and validate
// =============================================================================
// bootEnv(): first non-empty value among the given variable names.
// For each name, APP-prefixed form (LINEUP_DB_NAME) is checked before the
// plain form (DB_NAME), so one app can override a shared value.
$bootEnv = static function (array $names, string $default = ''): string {
    $prefix = strtoupper(str_replace('-', '_', APP_NAME)) . '_';
    foreach ($names as $name) {
        foreach ([$prefix . $name, $name] as $var) {
            $value = getenv($var);
            if ($value !== false && $value !== '') {
                return $value;
            }
        }
    }
    return $default;
};

// Load list: per-app entry, else default.
$loadList = $bootSettings['app_load'][APP_NAME] ?? $bootSettings['default_load'];

$GLOBALS['config'] = [
    'app_name' => $bootEnv(['APP_TITLE'], ucfirst(APP_NAME)),
    'debug'    => in_array(strtolower($bootEnv(['APP_DEBUG'], '0')), ['1', 'true', 'on', 'yes'], true),
    'load'     => $loadList,
    'db'       => [
        // 127.0.0.1 forces TCP. "localhost" makes PDO use the Unix socket and ignore the port.
        'host'    => $bootEnv(['DB_HOST'], '127.0.0.1'),
        'port'    => (int) $bootEnv(['DB_PORT'], '3306'),
        'name'    => $bootEnv(['DB_NAME', 'DB_DATABASE']),
        'user'    => $bootEnv(['DB_USER', 'DB_USERNAME']),
        'pass'    => $bootEnv(['DB_PASS', 'DB_PASSWORD']),
        'charset' => $bootEnv(['DB_CHARSET'], 'utf8mb4'),
    ],
];

foreach ($bootSettings['required_db'] as $key) {
    $value = $GLOBALS['config']['db'][$key] ?? '';
    if ($value === '' || $value === 0 || $value === false || $value === null) {
        $bootFail(
            'Configuration error: required settings missing.',
            "DB setting '$key' is empty. Check " . DB_CREDENTIALS_FILE
            . ' (expected putenv() for DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) '
            . 'and that putenv() is enabled on this host.'
        );
    }
}
unset($key, $value, $bootEnv);

// =============================================================================
// [BOOT-5] ERROR MODE  -- driven by config['debug']
// =============================================================================
// true  -> errors shown in the browser (development only)
// false -> hidden from visitors, still logged
if ($GLOBALS['config']['debug']) {
    ini_set('display_errors', '1');
}

// =============================================================================
// [BOOT-6] APP CODE  -- config and credentials are already loaded
// =============================================================================
// Sessions are opt-in per app ('session_apps' in [BOOT-0]).
if (in_array(APP_NAME, $bootSettings['session_apps'], true)
    && session_status() === PHP_SESSION_NONE) {
    $bootHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    // The host's default save path may be missing or unwritable, so use our own.
    $bootSessDir = dirname(SITE_ROOT, 2) . '/' . $bootSettings['session_dir'] . '/' . APP_NAME;
    if (!is_dir($bootSessDir)) {
        @mkdir($bootSessDir, 0700, true);
    }
    if (is_dir($bootSessDir) && is_writable($bootSessDir)) {
        session_save_path($bootSessDir);
        ini_set('session.gc_probability', '1');   // host defaults may disable cleanup
        ini_set('session.gc_divisor', '100');
        ini_set('session.gc_maxlifetime', '86400');
    } else {
        error_log('[bootstrap:' . APP_NAME . '] session dir not writable: ' . $bootSessDir
            . ' (falling back to PHP default: ' . session_save_path() . ')');
    }
    unset($bootSessDir);

    session_name(APP_NAME . '_sid');        // separate cookie per app
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $bootHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
    unset($bootHttps);
}

// Names are relative to config/<app>/ and may include subfolders. Order matters.
foreach ($GLOBALS['config']['load'] as $loadFile) {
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

// modules/registry.php is opt-in: only apps listed in 'registry_apps' look for it.
// It may live in either place; first match wins.
if (in_array(APP_NAME, $bootSettings['registry_apps'], true)) {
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
}

// Keep bootstrap-only variables out of page scope.
unset($bootSettings, $bootFail, $loadList, $loadFile, $loadPath,
      $registryCandidates, $registryFile, $registryLoaded);