<?php
/**
 * =============================================================================
 * FILE:     app/config.sample.php
 * PURPOSE:  Template for local settings. COPY to app/config.php and edit.
 * USED BY:  app/bootstrap.php
 * NOTES:    app/config.php is git-ignored so passwords never get committed.
 * =============================================================================
 */
return [
    // [CFG-APP] General
    'app_name' => 'Event Lineups',
    'debug'    => true,      // true = show PHP errors. Set false on a live server.
    'load' => ['helpers.php', 'db.php', 'selector_repo.php'],

    // [CFG-DB] MariaDB connection
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3307,
        'name'    => 'ngrinsell_croven_events',
        'user'    => 'ngrinsell_steven',
        'pass'    => '77385-aabca7s-sgng69',
        'charset' => 'utf8mb4',
    ],
];