<?php
/**
 * =============================================================================
 * FILE:     apps/lineup/app/modules/registry.php
 * PURPOSE:  Trusted list of modules available to the page and footer menu.
 *
 * HOW TO ADD A MODULE
 *   1. Add the PHP file inside apps/lineup/app/modules/ (this folder).
 *   2. Add its id, title, and filename to modules_list() below.
 *
 * Only entries in this registry can be loaded through the module endpoint.
 * =============================================================================
 */

/** [REG-LIST] The module list. Order here = order in the footer menu. */
function modules_list(): array
{
    return [
        ['id' => 'example-a', 'title' => 'Module A', 'file' => 'example_a.php'],
        ['id' => 'example-b', 'title' => 'Module B', 'file' => 'example_b.php'],
        ['id' => 'Import', 'title' => 'Import', 'file' => 'import_lineup.php'],
        ['id' => 'lineup', 'title' => 'Lineup', 'file' => 'lineup_view.php'],
    ];
}

/** Find a registered module by its public id. Never accepts a filename. */
function modules_find(string $id): ?array
{
    if ($id === '') {
        return null;
    }

    foreach (modules_list() as $module) {
        if (isset($module['id']) && hash_equals((string) $module['id'], $id)) {
            return $module;
        }
    }

    return null;
}

/** Render one module card. The module file receives $selected. */
function module_render(array $module, ?array $selected): void
{
    // Registry entries are trusted, but validate the filename defensively.
    $file = (string) ($module['file'] ?? '');
    if ($file === '' || basename($file) !== $file || !preg_match('/\A[a-zA-Z0-9_-]+\.php\z/', $file)) {
        echo '<p class="notice notice--error">This module is not configured correctly.</p>';
        return;
    }

    echo '<section class="module" id="mod-' . e($module['id']) . '" data-module-id="' . e($module['id']) . '">';
    echo '<h2 class="module__title">' . e($module['title']) . '</h2>';
    echo '<div class="module__body">';
    try {
        // Modules live beside this file, so __DIR__ is always correct,
        // regardless of where APP_DIR points.
        require __DIR__ . '/' . $file;
    } catch (Throwable $err) {
        echo '<p class="notice notice--error">This module could not load.</p>';
        if (cfg('debug')) {
            echo '<pre class="notice__debug">' . e($err->getMessage()) . '</pre>';
        }
    }
    echo '</div></section>';
}
