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
    'app_name' => 'My Site',
    'debug'    => true,      // true = show PHP errors. Set false on a live server.

    // [CFG-DB] MariaDB connection
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'your_database',
        'user'    => 'your_user',
        'pass'    => 'your_password',
        'charset' => 'utf8mb4',
    ],
];
