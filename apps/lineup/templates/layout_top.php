<?php
/**
 * =============================================================================
 * TEMPLATE: templates/layout_top.php
 * PURPOSE:  Everything from <!doctype> down to the opening <main>.
 *           Includes the sticky top bar with the dropdown.
 * EXPECTS:  $pageTitle (string), $items (array), $selected (array|null),
 *           $dbError (bool)
 * PAIRS WITH: templates/layout_bottom.php
 * =============================================================================
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <!-- [HEAD-VIEWPORT] viewport-fit=cover uses the full S25 Ultra screen;
         safe-area padding in app.css keeps content clear of cutout and edges. -->
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="dark">
    <meta name="theme-color" content="#0a0000">
    <title><?= e($pageTitle) ?></title>
    <!-- [HEAD-FONTS] Gothic fonts from the old site. Remove these 3 lines to
         go offline; CSS falls back to Georgia. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600&family=Uncial+Antiqua&display=swap">
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/app.js" defer></script>

    <!-- [HEAD-SCRIPTS] Scripts inserted via innerHTML (AJAX module loads) are
         inert by default. This re-creates them so the browser runs them.
         Only newly added nodes are handled; scripts present at page load are
         marked as done so they never run twice. -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var target = document.getElementById('module-content');
        if (!target) return;

        // Scripts already executed by the normal page load: leave alone.
        target.querySelectorAll('script').forEach(function (s) {
            s.setAttribute('data-activated', '1');
        });

        function activate(old) {
            if (old.hasAttribute('data-activated')) return;
            var fresh = document.createElement('script');
            Array.prototype.forEach.call(old.attributes, function (a) {
                fresh.setAttribute(a.name, a.value);
            });
            fresh.setAttribute('data-activated', '1');
            fresh.textContent = old.textContent;
            old.replaceWith(fresh);
        }

        new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.tagName === 'SCRIPT') { activate(node); return; }
                    node.querySelectorAll('script').forEach(activate);
                });
            });
        }).observe(target, { childList: true, subtree: true });
    });
    </script>
</head>
<body>

<!-- [BAR] Sticky top bar: centered title, then the dropdown strip ---------->
<header class="topbar">
    <h1 class="topbar__title"><?= e(cfg('app_name', 'My Site')) ?></h1>

    <!-- [BAR-FORM] GET form. Works with no JavaScript (Go button);
         app.js auto-submits on change when JS is available. -->
    <form class="picker" method="get" action="" data-autosubmit>
        <?php if (!empty($activeModule)): ?>
            <input type="hidden" name="module" value="<?= e($activeModule['id']) ?>">
        <?php endif; ?>
        <label class="picker__label" for="item">Choose</label>
        <select class="picker__select" id="item" name="item" <?= $items ? '' : 'disabled' ?>>
            <?php foreach ($items as $item): ?>
                <option value="<?= (int) $item['id'] ?>"
                    <?= ($selected && (int) $selected['id'] === (int) $item['id']) ? 'selected' : '' ?>>
                    <?= e($item['label']) ?>
                </option>
            <?php endforeach; ?>
            <?php if (!$items): ?>
                <option>No items yet</option>
            <?php endif; ?>
        </select>
        <button class="picker__go" type="submit">Go</button>
    </form>
</header>

<!-- [MAIN] Page content starts ------------------------------------------->
<main class="page">
<?php if ($dbError): ?>
    <p class="notice notice--error">
        The database could not be reached. Check the settings in app/config.php.
    </p>
    <?php if (is_string($dbError)): ?>
        <pre class="notice__debug"><?= e($dbError) ?></pre>
    <?php endif; ?>
<?php endif; ?>