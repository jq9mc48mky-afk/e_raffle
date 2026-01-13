<?php
require_once __DIR__ . '/raffle.php';

$db = get_db();
$mode = $_GET['mode'] ?? 'status';

if ($mode === 'start_roll') {
    $tier = $_GET['tier'] ?? '';
    if (!isset(PRIZES[$tier])) {
        http_response_code(400);
        echo 'Invalid tier';
        exit;
    }
    update_broadcast($db, 'rolling', $tier, null);
    echo 'ok';
    exit;
}

if ($mode === 'status') {
    $state = broadcast_state($db);
    $winner = null;
    if ($state['winner_id']) {
        $stmt = $db->prepare('SELECT * FROM winners WHERE id = ?');
        $stmt->execute([$state['winner_id']]);
        $winner = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $state['status'],
        'prize_tier' => $state['prize_tier'],
        'winner' => $winner,
        'updated_at' => $state['updated_at'],
    ]);
    exit;
}

http_response_code(400);
echo 'Invalid request';
