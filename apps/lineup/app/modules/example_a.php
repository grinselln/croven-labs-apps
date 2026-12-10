<?php
/**
 * =============================================================================
 * MODULE:   example_a  (copy this file to start a new module)
 * REGISTER: app/modules/registry.php
 * INPUT:    $selected = ['id'=>int, 'label'=>string] or null
 * RULE:     Output only the INSIDE of the card. The card frame and title
 *           come from module_render(). Escape everything with e().
 * =============================================================================
 */
?>
<p>Showing data for <strong><?= e($selected['label'] ?? 'nothing selected') ?></strong>.</p>
<p class="muted">Replace this with real content.</p>
