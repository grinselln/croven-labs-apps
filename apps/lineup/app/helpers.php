<?php
/**
 * =============================================================================
 * FILE:     app/helpers.php
 * PURPOSE:  Tiny, dependency-free helper functions used everywhere.
 * =============================================================================
 */

/** [HLP-ESC] Escape text for safe output in HTML. Use on EVERY dynamic value. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** [HLP-CFG] Read a config value with dot notation, e.g. cfg('db.host'). */
function cfg(string $path, mixed $default = null): mixed
{
    $node = $GLOBALS['config'] ?? [];
    foreach (explode('.', $path) as $key) {
        if (!is_array($node) || !array_key_exists($key, $node)) {
            return $default;
        }
        $node = $node[$key];
    }
    return $node;
}
