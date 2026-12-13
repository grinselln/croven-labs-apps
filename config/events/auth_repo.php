<?php
/**
 * =============================================================================
 * FILE:     config/events/auth_repo.php
 * PURPOSE:  Authentication queries for the events app.
 * RULE:     Only *_repo.php files call db(). Pages never write SQL.
 * =============================================================================
 */

/**
 * [AUTH-FIND] Find a user by username (users.name) for login.
 * Returns ['id' => ..., 'name' => ..., 'password_hash' => ...] or null.
 */
function auth_find_user_by_name(string $name): ?array
{
    $stmt = db()->prepare(
        'SELECT id, name, password_hash FROM users WHERE name = :name LIMIT 1'
    );
    $stmt->execute([':name' => $name]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}