<?php
/**
 * =============================================================================
 * FILE:     public/index.php
 * PURPOSE:  Main page. Renders one registered module at a time; module
 *           navigation can replace it through the AJAX endpoint.
 * =============================================================================
 */

// [PAGE-1] Boot --------------------------------------------------------------
// require __DIR__ . '/../app/bootstrap.php';
require_once dirname(__DIR__, 3) . '/config/lineup/lineup_config.php';

// [PAGE-2] Load selector data ------------------------------------------------
$items   = [];
$dbError = false;
try {
    $items = selector_items();
} catch (Throwable $err) {
    $dbError = true;
    if (cfg('debug')) {
        error_log('selector_items failed: ' . $err->getMessage());
    }
}

// [PAGE-3] Resolve selected item and active module ----------------------------
$selected = selector_resolve($items, $_GET['item'] ?? null);
$modules  = modules_list();

$defaultModule = $modules[0] ?? null;
$activeModule  = modules_find((string) ($_GET['module'] ?? '')) ?? $defaultModule;

$pageTitle = $selected
    ? $selected['label'] . ' | ' . cfg('app_name')
    : cfg('app_name');

// [PAGE-4] Render ------------------------------------------------------------
require TPL_DIR . '/layout_top.php';
?>
<main
    class="page"
    id="module-content"
    data-module-endpoint="ajax/load_module.php"
    data-default-module="<?= e($defaultModule['id'] ?? '') ?>"
    data-app-name="<?= e(cfg('app_name', 'My Site')) ?>"
    aria-live="polite"
    aria-busy="false"
>
    <?php if ($dbError): ?>
        <p class="notice notice--error">
            The database could not be reached. Check the settings in app/config.php.
        </p>
    <?php endif; ?>

    <?php if ($activeModule): ?>
        <?php module_render($activeModule, $selected); ?>
    <?php else: ?>
        <p class="notice">No modules have been registered yet.</p>
    <?php endif; ?>
</main>
<?php
require TPL_DIR . '/layout_bottom.php';
