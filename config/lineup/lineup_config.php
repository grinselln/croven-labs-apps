<?php
/**
 * =============================================================================
 * FILE:     config/lineup/lineup_config.php
 * PURPOSE:  App settings. Contains NO secrets: database values come from the
 *           shared db_credentials.php, which bootstrap.php loads first.
 * USED BY:  config/lineup/bootstrap.php  ($GLOBALS['config'])
 * =============================================================================
 */
return [
    // [CFG-APP] General
    'app_name' => 'Event Lineups',
    'debug'    => false,     // true = show PHP errors. Keep false on a live server.

    // [CFG-DB] MariaDB connection (values set by db_credentials.php via putenv)
    'db' => [
        'host'    => getenv('DB_HOST')    ?: '127.0.0.1',
        'port'    => (int) (getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME')    ?: '',
        'user'    => getenv('DB_USER')    ?: '',
        'pass'    => getenv('DB_PASS')    ?: '',
        'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
    ],
];