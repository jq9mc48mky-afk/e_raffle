<?php
require_once __DIR__ . '/raffle.php';

$db = get_db();
$winners = fetch_winners($db);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="raffle_winners.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Name', 'Branch', 'Class', 'Loan', 'Prize', 'Drawn At']);
foreach ($winners as $winner) {
    fputcsv($output, [
        $winner['name'],
        $winner['branch'],
        $winner['branch_class'],
        $winner['loan'],
        PRIZES[$winner['prize_tier']]['label'],
        $winner['drawn_at'],
    ]);
}

fclose($output);
