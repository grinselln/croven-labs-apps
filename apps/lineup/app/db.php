<?php
/**
 * =============================================================================
 * FILE:     app/db.php
 * PURPOSE:  One shared PDO connection to MariaDB.
 * USED BY:  app/selector_repo.php (and future *_repo.php files)
 * RULE:     Only *_repo.php files call db(). Pages and modules never write SQL.
 * =============================================================================
 */

/** [DB-CONN] Returns the shared connection, creating it on first use. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c   = cfg('db');
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'], $c['port'], $c['name'], $c['charset']);

    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // fail loudly
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,                    // real prepared statements
    ]);
    return $pdo;
}
