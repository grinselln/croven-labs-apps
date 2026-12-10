<?php
/**
 * =============================================================================
 * FILE:     app/selector_repo.php
 * PURPOSE:  All database access for the top-of-page dropdown.
 * TABLE:    selector_items  (see sql/001_selector_items.sql)
 * USED BY:  public/index.php
 * =============================================================================
 */

/**
 * [SEL-LIST] Active dropdown items, in display order.
 * @return array<int, array{id:int, label:string}>
 */
function selector_items(): array
{
    $sql = 'SELECT id,display_name as label
              FROM vw_lineups_festival_list
          ORDER BY display_name';
    return db()->query($sql)->fetchAll();
}

/**
 * [SEL-PICK] Decide which item is selected.
 * Takes the id from the URL (?item=3) but ONLY accepts it if it exists in
 * $items. Falls back to the first item. Returns null if the list is empty.
 */
function selector_resolve(array $items, mixed $requestedId): ?array
{
    foreach ($items as $item) {
        if ((string) $item['id'] === (string) $requestedId) {
            return $item;
        }
    }
    return $items[0] ?? null;
}
