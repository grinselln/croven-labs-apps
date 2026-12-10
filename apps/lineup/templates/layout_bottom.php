<?php
/**
 * =============================================================================
 * TEMPLATE: templates/layout_bottom.php
 * PURPOSE:  Footer and reusable slide-up module navigation.
 * PAIRS WITH: templates/layout_top.php
 * EXPECTS:  $modules, $activeModule
 * =============================================================================
 */
?>

</main><!-- Close .page before rendering the footer -->

<!-- [FOOT] Footer and module navigation ------------------------------------->
<footer class="footer">
    <p class="muted"><?= e(cfg('app_name', 'My Site')) ?></p>
    <?php if (!empty($modules)): ?>
        <button
            class="module-menu__toggle"
            id="module-menu-toggle"
            type="button"
            aria-controls="module-menu"
            aria-expanded="false"
        >
            <span aria-hidden="true">☰</span>
            <span>Modules</span>
            <span class="module-menu__toggle-chevron" aria-hidden="true">⌃</span>
        </button>
    <?php endif; ?>
</footer>

<?php if (!empty($modules)): ?>
    <button
        class="module-menu__backdrop"
        id="module-menu-backdrop"
        type="button"
        aria-label="Close module menu"
        tabindex="-1"
        aria-hidden="true"
    ></button>

    <nav
        class="module-menu"
        id="module-menu"
        aria-label="Module navigation"
        aria-hidden="true"
        inert
    >
        <div class="module-menu__inner">
            <div class="module-menu__heading">
                <h2>Available Modules</h2>
                <button class="module-menu__close" id="module-menu-close" type="button" aria-label="Close module menu">×</button>
            </div>
            <ul class="module-menu__list">
                <?php foreach ($modules as $module): ?>
                    <li>
                        <a
                            class="module-menu__link<?= (!empty($activeModule) && $activeModule['id'] === $module['id']) ? ' is-active' : '' ?>"
                            href="?module=<?= rawurlencode($module['id']) ?><?= isset($_GET['item']) ? '&amp;item=' . (int) $_GET['item'] : '' ?>"
                            data-module-id="<?= e($module['id']) ?>"
                            data-module-title="<?= e($module['title']) ?>"
                            <?= (!empty($activeModule) && $activeModule['id'] === $module['id']) ? 'aria-current="page"' : '' ?>
                        >
                            <span><?= e($module['title']) ?></span>
                            <span class="module-menu__link-arrow" aria-hidden="true">›</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="module-menu__hint">Choose a module to display it on this page.</p>
        </div>
    </nav>
<?php endif; ?>

</body>
</html>
