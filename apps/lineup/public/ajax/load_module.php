<?php
/**
 * =============================================================================
 * FILE:     public/ajax/load_module.php
 * PURPOSE:  Return the HTML for one registered module (AJAX only).
 * SECURITY: Accepts a registry id, never a path or PHP filename.
 * =============================================================================
 */

require_once dirname(__DIR__, 4) . '/config/lineup/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Method not allowed.');
}

$moduleId = isset($_GET['module']) && is_string($_GET['module'])
    ? trim($_GET['module'])
    : '';
$module = modules_find($moduleId);

if (!$module) {
    http_response_code(404);
    exit('The requested module was not found.');
}

$items = [];
$selected = null;
try {
    $items = selector_items();
    $selected = selector_resolve($items, $_GET['item'] ?? null);
} catch (Throwable $err) {
    // Modules remain available if the selector database is temporarily down.
    if (cfg('debug')) {
        error_log('AJAX module selector lookup failed: ' . $err->getMessage());
    }
}

module_render($module, $selected);
