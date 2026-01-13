<?php
require_once __DIR__ . '/raffle.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?toast=' . urlencode('Invalid request.') . '&type=danger');
    exit;
}

if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
    header('Location: index.php?toast=' . urlencode('Please upload a valid CSV file.') . '&type=danger');
    exit;
}

$filename = $_FILES['csv_file']['tmp_name'];
$handle = fopen($filename, 'r');
if (!$handle) {
    header('Location: index.php?toast=' . urlencode('Unable to read uploaded file.') . '&type=danger');
    exit;
}

set_time_limit(0);

$db = get_db();
$db->beginTransaction();
$db->exec('PRAGMA temp_store=MEMORY');
$db->exec('PRAGMA cache_size=200000');

$insert = $db->prepare('INSERT OR IGNORE INTO entries (raffle_id, name, branch, branch_class, loan, participant_key, created_at)
    VALUES (?, ?, ?, ?, ?, ?, datetime("now"))');

$headers = fgetcsv($handle);
$expectedHeaders = ['Name', 'Branch', 'Loan', 'E-Raffle ID'];
if ($headers && array_map('trim', $headers) !== $expectedHeaders) {
    fclose($handle);
    $db->rollBack();
    header('Location: index.php?toast=' . urlencode('CSV headers do not match the required template.') . '&type=danger');
    exit;
}

$imported = 0;
while (($row = fgetcsv($handle)) !== false) {
    if (count($row) < 4) {
        continue;
    }
    [$name, $branch, $loan, $raffleId] = array_map('trim', $row);
    if ($name === '' || $branch === '' || $loan === '' || $raffleId === '') {
        continue;
    }
    $class = branch_class($branch);
    $key = participant_key($name, $branch, $loan);
    $insert->execute([$raffleId, $name, $branch, $class, $loan, $key]);
    $imported += $insert->rowCount();
}

fclose($handle);
$db->commit();

$message = 'Imported ' . number_format($imported) . ' entries.';
header('Location: index.php?toast=' . urlencode($message) . '&type=success');
