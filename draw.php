<?php
require_once __DIR__ . '/raffle.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?toast=' . urlencode('Invalid request.') . '&type=danger');
    exit;
}

$tier = $_POST['tier'] ?? '';
$db = get_db();

[$winner, $error] = draw_winner($db, $tier);
if ($error) {
    header('Location: index.php?toast=' . urlencode($error) . '&type=danger');
    exit;
}

if ($winner) {
    update_broadcast($db, 'winner', $tier, (int) $winner['id']);
    $message = PRIZES[$tier]['label'] . ' winner: ' . $winner['name'];
    header('Location: index.php?toast=' . urlencode($message) . '&type=success');
    exit;
}

header('Location: index.php?toast=' . urlencode('No winner could be drawn.') . '&type=warning');
