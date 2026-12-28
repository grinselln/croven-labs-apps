<?php
// Save as public/ajax/lineup_view.php
require_once dirname(__DIR__, 4) . '/config/lineup/bootstrap.php';
ini_set('display_errors', '0');
ob_start();

function lv_json(array $payload, int $status = 200): void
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
    error_log('lineup_view endpoint: ' . $e->getMessage());
    lv_json(['success' => false, 'message' => 'Server error.'], 500);
});

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    lv_json(['success' => false, 'message' => 'Method not allowed.'], 405);
}

// TODO: replace with the site's login, permission and CSRF checks.
function lv_is_allowed(): bool { return false; }
if (!lv_is_allowed()) {
    lv_json(['success' => false, 'message' => 'Not allowed.'], 403);
}

$action     = (string) ($_POST['action'] ?? '');
$festivalId = (string) ($_POST['festival_id'] ?? '');
if (!ctype_digit($festivalId)) {
    lv_json(['success' => false, 'message' => 'No event selected.'], 400);
}
if ($action !== 'load') {
    lv_json(['success' => false, 'message' => 'Unknown action.'], 400);
}

$pdo = db(); // assumed to return a PDO
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->prepare(
    'SELECT ID, day, stage, performer, start_Time, end_Time,
            start_minutes, end_minutes, Steven, Nicole, Sophia, Raen
       FROM vw_Lineups_transactions_detail_prefs
      WHERE festival_ID = ?
      ORDER BY day_ord, day, start_minutes, stage'
);
$stmt->execute([(int) $festivalId]);
lv_json(['success' => true, 'sets' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
