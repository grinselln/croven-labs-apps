<?php
/**
 * =============================================================================
 * FILE:     public/ajax/import_lineup.php
 * PURPOSE:  JSON endpoint for the Import Lineup module. Handles:
 *             load_import_logic, save_import_logic, preview, preview_db,
 *             check_existing, import
 * RETURNS:  Always JSON, including on errors (never an HTML page).
 * =============================================================================
 */

require_once dirname(__DIR__, 4) . '/config/lineup/bootstrap.php';

// Keep PHP notices/warnings out of the response body so JSON stays valid.
ini_set('display_errors', '0');
ob_start();

function lu_json(array $payload, int $status = 200): void
{
    if (ob_get_length()) { ob_clean(); }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log('import_lineup endpoint: ' . $e->getMessage());
    $msg = cfg('debug') ? $e->getMessage() : 'Server error.';
    lu_json(['success' => false, 'message' => $msg, 'errors' => [$msg]], 500);
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    lu_json(['success' => false, 'message' => 'Method not allowed.'], 405);
}

// ── Database handle ──────────────────────────────────────────────────────────
// ASSUMPTION: app/db.php exposes db() returning a PDO. Adjust if it differs.
$pdo = function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null);
if (!($pdo instanceof PDO)) {
    lu_json(['success' => false, 'message' => 'No database connection (check db() in app/db.php).'], 500);
}
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$action      = (string) ($_POST['action'] ?? '');
$festival_id = (string) ($_POST['festival_id'] ?? '');

if ($festival_id === '' || !ctype_digit($festival_id)) {
    lu_json(['success' => false, 'message' => 'No event selected.', 'errors' => ['No event selected.']]);
}

switch ($action) {

    // ── Load saved specs ─────────────────────────────────────────────────────
    case 'load_import_logic': {
        $stmt = $pdo->prepare('SELECT * FROM vw_lineups_festival_config WHERE festival_id = ?');
        $stmt->execute([$festival_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            lu_json([
                'success'      => true,
                'found'        => true,
                'column_map'   => json_decode($row['column_map']   ?? '', true) ?: (object) [],
                'valid_days'   => json_decode($row['valid_days']   ?? '', true) ?: [],
                'valid_stages' => json_decode($row['valid_stages'] ?? '', true) ?: [],
                'attendees'    => json_decode($row['attendees']    ?? '', true) ?: [],
                'stage_format' => json_decode($row['stage_format'] ?? '', true) ?: (object) [],
                'complete'     => isset($row['complete']) ? (int) $row['complete'] : 0,
            ]);
        }

        // No saved logic: derive a column map from the uploaded file's header row.
        $from_file = [];
        if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK
            && strtolower(pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION)) === 'xlsx') {
            $sheet = lu_read_sheet($_FILES['import_file']['tmp_name']);
            if ($sheet !== null && !empty($sheet[0])) {
                foreach ($sheet[0] as $idx => $val) {
                    $from_file[lu_index_to_letter($idx)] = [
                        'table' => 'festival_transactions',
                        'field' => '',
                        'label' => $val,
                    ];
                }
            }
        }
        lu_json(['success' => true, 'found' => false, 'column_map_from_file' => $from_file]);
    }

    // ── Save specs ───────────────────────────────────────────────────────────
    case 'save_import_logic': {
        $data = json_decode((string) ($_POST['logic_data'] ?? ''), true);
        if (!is_array($data)) {
            lu_json(['success' => false, 'message' => 'Could not parse logic data.']);
        }
        $stmt = $pdo->prepare('CALL sp_lineups_save_import_logic(?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $festival_id,
            json_encode($data['column_map']   ?? []),
            json_encode($data['valid_days']   ?? []),
            json_encode($data['valid_stages'] ?? []),
            json_encode($data['attendees']    ?? []),
            json_encode($data['stage_format'] ?? []),
            !empty($data['complete']) ? 1 : 0,
        ]);
        $stmt->closeCursor();
        lu_json(['success' => true]);
    }

    // ── Preview from uploaded file ───────────────────────────────────────────
    case 'preview': {
        $stmt = $pdo->prepare('SELECT * FROM vw_lineups_festival_config WHERE festival_id = ?');
        $stmt->execute([$festival_id]);
        $cfg = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cfg) {
            lu_json(['success' => false, 'errors' => ['No import specs saved for this event. Save them in Import Specs first.']]);
        }

        $logic = [
            'column_map'   => lu_build_column_map(json_decode($cfg['column_map'] ?? '', true) ?: []),
            'valid_days'   => json_decode($cfg['valid_days']   ?? '', true) ?: [],
            'valid_stages' => json_decode($cfg['valid_stages'] ?? '', true) ?: [],
            'complete'     => isset($cfg['complete']) ? (int) $cfg['complete'] : 0,
        ];

        if (!isset($_FILES['import_file']) || $_FILES['import_file']['error'] !== UPLOAD_ERR_OK) {
            lu_json(['success' => false, 'errors' => ['No file uploaded or upload error.']]);
        }
        if (strtolower(pathinfo($_FILES['import_file']['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
            lu_json(['success' => false, 'errors' => ['Only .xlsx files are accepted.']]);
        }
        lu_json(lu_parse_spreadsheet($_FILES['import_file']['tmp_name'], $logic));
    }

    // ── Preview what's already in the DB ─────────────────────────────────────
    case 'preview_db': {
        $stmt = $pdo->prepare(
            'SELECT * FROM vw_Lineups_transactions_detail_prefs WHERE festival_ID = ? ORDER BY day_ord, start_minutes'
        );
        $stmt->execute([$festival_id]);
        $db_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $cs = $pdo->prepare('SELECT attendees FROM vw_lineups_festival_config WHERE festival_id = ?');
        $cs->execute([$festival_id]);
        $attendees = json_decode((string) ($cs->fetchColumn() ?: '[]'), true) ?: [];

        $norm   = fn($s) => strtolower(trim((string) $s));
        $lookup = [];
        foreach (($db_rows ? array_keys($db_rows[0]) : []) as $col) {
            $lookup[$norm($col)] = $col;
        }
        $viewer_cols = [];
        foreach ($attendees as $a) {
            if (isset($lookup[$norm($a)])) { $viewer_cols[] = $lookup[$norm($a)]; }
        }

        $rows_out = array_map(function ($row) use ($viewer_cols) {
            $prefs = [];
            foreach ($viewer_cols as $viewer) {
                $val = strtoupper(trim((string) ($row[$viewer] ?? '')));
                if ($val === '') { continue; }
                $prefs[] = ['viewer' => $viewer, 'want' => $val === 'W' ? 1 : 0, 'need' => $val === 'N' ? 1 : 0];
            }
            return [
                'row_num'     => (int) ($row['ID'] ?? 0),
                'day'         => $row['day']        ?? '',
                'start_Time'  => $row['start_Time'] ?? '',
                'end_Time'    => $row['end_Time']   ?? '',
                'performer'   => $row['performer']  ?? '',
                'stage'       => $row['stage']      ?? '',
                'preferences' => $prefs,
                'has_error'   => false,
                'row_errors'  => [],
            ];
        }, $db_rows);

        lu_json([
            'success'      => true,
            'errors'       => [],
            'rows'         => $rows_out,
            'trans_count'  => count($rows_out),
            'pref_count'   => array_sum(array_map(fn($r) => count($r['preferences']), $rows_out)),
            'viewer_names' => $viewer_cols,
        ]);
    }

    // ── Existing-data check ──────────────────────────────────────────────────
    case 'check_existing': {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM lineups_transactions WHERE festival_ID = ?');
        $stmt->execute([$festival_id]);
        $count = (int) $stmt->fetchColumn();
        lu_json(['success' => true, 'exists' => $count > 0, 'count' => $count]);
    }

    // ── Commit import ────────────────────────────────────────────────────────
    case 'import': {
        $rows_json = (string) ($_POST['rows'] ?? '');
        $decoded   = json_decode($rows_json, true);
        if ($rows_json === '' || !is_array($decoded) || !$decoded) {
            lu_json(['success' => false, 'message' => 'Could not decode row data.']);
        }
        $stmt = $pdo->prepare('CALL sp_lineups_import_commit(:fid, :rows, @trans_count, @pref_count)');
        $stmt->execute([':fid' => $festival_id, ':rows' => $rows_json]);
        $stmt->closeCursor();
        $out = $pdo->query('SELECT @trans_count AS trans_count, @pref_count AS pref_count')->fetch(PDO::FETCH_ASSOC);
        lu_json([
            'success'     => true,
            'message'     => 'Import complete.',
            'trans_count' => (int) ($out['trans_count'] ?? 0),
            'pref_count'  => (int) ($out['pref_count'] ?? 0),
        ]);
    }

    default:
        lu_json(['success' => false, 'message' => 'Unknown action.'], 400);
}

// =============================================================================
// Helpers (prefixed lu_ to avoid clashing with app helpers)
// =============================================================================

function lu_col_letter_to_index(string $col): int
{
    $col = strtoupper($col);
    $idx = 0;
    for ($i = 0, $n = strlen($col); $i < $n; $i++) {
        $idx = $idx * 26 + (ord($col[$i]) - 64);
    }
    return $idx - 1;
}

function lu_index_to_letter(int $i): string
{
    $s = '';
    $i++;
    while ($i > 0) {
        $r = ($i - 1) % 26;
        $s = chr(65 + $r) . $s;
        $i = intdiv($i - 1, 26);
    }
    return $s;
}

/** Letter-keyed map ("A" => mapping) -> index-keyed map (0 => mapping). Handles AA+. */
function lu_build_column_map(array $letter_map): array
{
    $out = [];
    foreach ($letter_map as $letter => $mapping) {
        $out[lu_col_letter_to_index((string) $letter)] = $mapping;
    }
    return $out;
}

/** Read sheet1 of an xlsx into a list of rows (each: col index => string). Null on failure. */
function lu_read_sheet(string $path): ?array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) { return null; }

    $shared = [];
    $ss_xml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ss_xml) {
        $ss = new SimpleXMLElement($ss_xml);
        foreach ($ss->si as $si) {
            $text = '';
            if (isset($si->t)) {
                $text = (string) $si->t;
            } elseif (isset($si->r)) {
                foreach ($si->r as $r) { $text .= (string) $r->t; }
            }
            $shared[] = $text;
        }
    }

    $sheet_xml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!$sheet_xml) { return null; }

    $sheet = new SimpleXMLElement($sheet_xml);
    $rows  = [];
    foreach ($sheet->sheetData->row as $row) {
        $data = [];
        foreach ($row->c as $cell) {
            $col = lu_col_letter_to_index(preg_replace('/[0-9]/', '', (string) $cell['r']));
            $val = isset($cell->v) ? (string) $cell->v : '';
            if ((string) $cell['t'] === 's') { $val = $shared[(int) $val] ?? ''; }
            $data[$col] = $val;
        }
        $rows[] = $data;
    }
    return $rows;
}

function lu_parse_spreadsheet(string $tmp_path, array $logic): array
{
    $raw_rows = lu_read_sheet($tmp_path);
    if ($raw_rows === null) {
        return ['success' => false, 'errors' => ['Could not read worksheet data.']];
    }
    if (empty($raw_rows)) {
        return ['success' => false, 'errors' => ['Spreadsheet appears to be empty.']];
    }

    $header_row = array_shift($raw_rows);
    $col_map    = $logic['column_map'];

    // Viewer columns: mapped as "attendee", or unmapped with a non-empty header.
    $viewer_cols = [];
    foreach ($header_row as $idx => $header) {
        $header = trim($header);
        if ($header === '') { continue; }
        if (isset($col_map[$idx]) && strtolower($col_map[$idx]['field'] ?? '') === 'attendee') {
            $viewer_cols[$idx] = $col_map[$idx]['label'] ?? $header;
        } elseif (!isset($col_map[$idx])) {
            $viewer_cols[$idx] = $header;
        }
    }

    $field_col = [];
    foreach ($col_map as $idx => $mapping) {
        $field_col[strtolower($mapping['field'] ?? '')] = $idx;
    }
    $get_col = fn($f) => $field_col[strtolower($f)] ?? null;

    $valid_days   = array_map('strtolower', $logic['valid_days']   ?: []);
    $valid_stages = array_map('strtolower', $logic['valid_stages'] ?: []);
    $is_complete  = !empty($logic['complete']);

    $core_fields = ['day', 'start_Time', 'end_Time', 'performer', 'stage'];
    $mapped_core = [];
    foreach ($core_fields as $f) { $mapped_core[$f] = $get_col($f) !== null; }

    $errors = [];
    if ($is_complete) {
        foreach ($core_fields as $f) {
            if (!$mapped_core[$f]) {
                $errors[] = "This event's specs are marked Complete, but no column is mapped to '{$f}'.";
            }
        }
    }

    $rows_out = [];
    $row_num  = 2;
    foreach ($raw_rows as $row) {
        $row_errors = [];
        $val = fn($f) => $mapped_core[$f] ? trim($row[$get_col($f)] ?? '') : null;

        $day = $val('day'); $start = $val('start_Time'); $end = $val('end_Time');
        $performer = $val('performer'); $stage = $val('stage');

        if ($is_complete) {
            if ($mapped_core['day']        && $day === '')       $row_errors[] = "Row {$row_num}: Day is empty.";
            if ($mapped_core['start_Time'] && $start === '')     $row_errors[] = "Row {$row_num}: Start time is empty.";
            if ($mapped_core['end_Time']   && $end === '')       $row_errors[] = "Row {$row_num}: End time is empty.";
            if ($mapped_core['performer']  && $performer === '') $row_errors[] = "Row {$row_num}: Performer/Band is empty.";
            if ($mapped_core['stage']      && $stage === '')     $row_errors[] = "Row {$row_num}: Stage is empty.";
        }
        if ($mapped_core['day'] && $day !== '' && !in_array(strtolower($day), $valid_days, true)) {
            $row_errors[] = "Row {$row_num}: Invalid day value '{$day}'.";
        }
        if ($mapped_core['stage'] && $stage !== '' && !in_array(strtolower($stage), $valid_stages, true)) {
            $row_errors[] = "Row {$row_num}: Invalid stage value '{$stage}'.";
        }

        $prefs = [];
        foreach ($viewer_cols as $v_idx => $viewer) {
            $p = strtoupper(trim((string) ($row[$v_idx] ?? '')));
            if ($p === '') { continue; }
            if ($p !== 'N' && $p !== 'W') {
                $row_errors[] = "Row {$row_num}: Invalid preference value '{$p}' for viewer '{$viewer}' (must be N or W).";
            } else {
                $prefs[] = ['viewer' => $viewer, 'want' => $p === 'W' ? 1 : 0, 'need' => $p === 'N' ? 1 : 0];
            }
        }

        $errors = array_merge($errors, $row_errors);
        $rows_out[] = [
            'row_num'     => $row_num,
            'day'         => $day       ?? '',
            'start_Time'  => $start     ?? '',
            'end_Time'    => $end       ?? '',
            'performer'   => $performer ?? '',
            'stage'       => $stage     ?? '',
            'preferences' => $prefs,
            'has_error'   => !empty($row_errors),
            'row_errors'  => $row_errors,
        ];
        $row_num++;
    }

    return [
        'success'      => empty($errors),
        'errors'       => $errors,
        'rows'         => $rows_out,
        'trans_count'  => count($rows_out),
        'pref_count'   => array_sum(array_map(fn($r) => count($r['preferences']), $rows_out)),
        'viewer_names' => array_values($viewer_cols),
        'complete'     => $is_complete ? 1 : 0,
        'mapped_core'  => $mapped_core,
    ];
}