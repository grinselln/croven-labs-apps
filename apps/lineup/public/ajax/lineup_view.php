<?php
// Save as public/ajax/lineup_view.php
require_once dirname(__DIR__, 4) . '/config/lineup/bootstrap.php';
require_once CONFIG_DIR . '/lineup_view_repo.php';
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

// No login by the site owner's choice: the schedule and picks are public.
function lv_can_see_picks(): bool { return true; }

$action     = (string) ($_POST['action'] ?? '');
$festivalId = (string) ($_POST['festival_id'] ?? '');
if (!ctype_digit($festivalId)) {
    lv_json(['success' => false, 'message' => 'No event selected.'], 400);
}
if ($action !== 'load') {
    lv_json(['success' => false, 'message' => 'Unknown action.'], 400);
}

$withPicks = lv_can_see_picks();
lv_json([
    'success'    => true,
    'show_picks' => $withPicks,
    'sets'       => lineup_view_sets((int) $festivalId, $withPicks),
]);
