<?php
require_once __DIR__ . '/raffle.php';
$db = get_db();
$state = broadcast_state($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Raffle Stage</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="stage-body">
<div class="stage-screen">
    <div class="stage-banner" id="prize-banner">READY TO DRAW</div>
    <div class="stage-center">
        <div class="stage-status" id="stage-status">Awaiting next draw</div>
        <div class="stage-winner" id="stage-winner"></div>
        <div class="stage-branch" id="stage-branch"></div>
    </div>
</div>

<script>
const prizeLabels = <?php echo json_encode(array_map(fn($p) => $p['label'], PRIZES)); ?>;
</script>
<script src="assets/stage.js"></script>
</body>
</html>
