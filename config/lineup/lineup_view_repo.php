<?php
/**
 * FILE:    config/lineup/lineup_view_repo.php
 * PURPOSE: Database access for the Lineup module.
 * VIEW:    vw_Lineups_transactions_detail_prefs
 */

/** Sets for one event. Family picks are only selected when $withPicks is true. */
function lineup_view_sets(int $festivalId, bool $withPicks): array
{
    $columns = 'ID, day, stage, performer, start_Time, end_Time, start_minutes, end_minutes';
    if ($withPicks) {
        $columns .= ', Steven, Nicole, Sophia, Raen';
    }
    $stmt = db()->prepare(
        "SELECT $columns
           FROM vw_Lineups_transactions_detail_prefs
          WHERE festival_ID = ?
          ORDER BY day_ord, day, start_minutes, stage"
    );
    $stmt->execute([$festivalId]);
    return $stmt->fetchAll();
}
