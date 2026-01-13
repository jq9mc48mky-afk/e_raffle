<?php
require_once __DIR__ . '/raffle.php';

$db = get_db();

$filters = [
    'name' => trim($_GET['name'] ?? ''),
    'branch' => trim($_GET['branch'] ?? ''),
    'class' => trim($_GET['class'] ?? ''),
    'loan' => trim($_GET['loan'] ?? ''),
];

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];
if ($filters['name'] !== '') {
    $where[] = 'name LIKE ?';
    $params[] = '%' . $filters['name'] . '%';
}
if ($filters['branch'] !== '') {
    $where[] = 'branch = ?';
    $params[] = $filters['branch'];
}
if ($filters['class'] !== '') {
    $where[] = 'branch_class = ?';
    $params[] = $filters['class'];
}
if ($filters['loan'] !== '') {
    $where[] = 'loan LIKE ?';
    $params[] = '%' . $filters['loan'] . '%';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$countStmt = $db->prepare('SELECT COUNT(*) FROM entries ' . $whereSql);
$countStmt->execute($params);
$totalEntries = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalEntries / $perPage));

$listStmt = $db->prepare('SELECT * FROM entries ' . $whereSql . ' ORDER BY id DESC LIMIT ? OFFSET ?');
$listParams = array_merge($params, [$perPage, $offset]);
$listStmt->execute($listParams);
$entries = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$counts = prize_counts($db);
$winners = fetch_winners($db);
$grandDrawn = is_grand_drawn($db);

function toast_message(): ?array {
    if (!isset($_GET['toast'])) {
        return null;
    }
    $type = $_GET['type'] ?? 'info';
    $message = trim($_GET['toast']);
    if ($message === '') {
        return null;
    }
    return ['type' => $type, 'message' => $message];
}

$toast = toast_message();

function format_quota(string $tier, array $counts): string {
    return $counts[$tier] . ' / ' . PRIZES[$tier]['quota'];
}

function draw_disabled(PDO $db, string $tier): bool {
    [$allowed] = draw_allowed($db, $tier);
    return !$allowed;
}

$branches = array_keys(BRANCH_CLASSES);
$classes = ['A', 'B'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>E-Raffle Controller</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1 class="display-5 fw-bold">E-Raffle Control Center</h1>
            <p class="text-secondary mb-0">Monitor entries, manage draws, and sync the stage display.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-light" href="stage.php" target="_blank">Open Stage Display</a>
            <a class="btn btn-outline-info" href="export_winners.php">Export Winners (Excel)</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card bg-black border-secondary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Import Participants (CSV)</h5>
                    <p class="text-secondary">Use the template headers: Name, Branch, Loan, E-Raffle ID.</p>
                    <form action="import.php" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Upload & Import</button>
                    </form>
                    <hr class="border-secondary">
                    <h6>Quick Stats</h6>
                    <div class="d-flex justify-content-between">
                        <span>Total Entries</span>
                        <strong><?= number_format($totalEntries) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Remaining Eligible (All)</span>
                        <strong><?= number_format(entries_remaining($db, 'all', true)) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Grand Prize Drawn</span>
                        <strong><?= $grandDrawn ? 'Yes' : 'No' ?></strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card bg-black border-secondary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Draw Controls</h5>
                    <p class="text-secondary">Start the roll on the stage display, then finalize the winner.</p>
                    <div class="row g-3">
                        <?php foreach (PRIZES as $tier => $prize): ?>
                            <div class="col-md-6">
                                <div class="border border-secondary rounded p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1 text-uppercase text-info"><?= htmlspecialchars($prize['label']) ?></h6>
                                            <small class="text-secondary">Quota: <?= format_quota($tier, $counts) ?></small>
                                        </div>
                                        <?php if (str_contains($tier, 'major')): ?>
                                            <span class="badge bg-warning text-dark"><?= $prize['class'] === 'A' ? 'Class A' : 'Class B' ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 d-flex flex-column gap-2">
                                        <button class="btn btn-outline-info btn-sm" data-roll-tier="<?= $tier ?>" <?= draw_disabled($db, $tier) ? 'disabled' : '' ?>>Start Roll</button>
                                        <form action="draw.php" method="post">
                                            <input type="hidden" name="tier" value="<?= $tier ?>">
                                            <button type="submit" class="btn btn-success btn-sm w-100" <?= draw_disabled($db, $tier) ? 'disabled' : '' ?>>Finalize Winner</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <p class="mt-3 text-warning small mb-0">Major Prize draws Class B first (4 slots), then Class A (6 slots).</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mt-2">
        <div class="col-lg-6">
            <div class="card bg-black border-secondary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Winners</h5>
                    <div class="winner-list">
                        <?php if (!$winners): ?>
                            <p class="text-secondary">No winners yet. Start a draw to populate the list.</p>
                        <?php else: ?>
                            <?php foreach ($winners as $winner): ?>
                                <div class="winner-card animate-in">
                                    <div class="d-flex justify-content-between">
                                        <strong><?= htmlspecialchars($winner['name']) ?></strong>
                                        <span class="badge bg-info text-dark"><?= htmlspecialchars(PRIZES[$winner['prize_tier']]['label']) ?></span>
                                    </div>
                                    <div class="text-secondary small"><?= htmlspecialchars($winner['branch']) ?> · <?= htmlspecialchars($winner['loan']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card bg-black border-secondary shadow-sm h-100">
                <div class="card-body">
                    <h5 class="card-title">Participants</h5>
                    <form class="row g-2 mb-3" method="get">
                        <div class="col-md-6">
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Filter by name" value="<?= htmlspecialchars($filters['name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <input type="text" name="loan" class="form-control form-control-sm" placeholder="Filter by loan" value="<?= htmlspecialchars($filters['loan']) ?>">
                        </div>
                        <div class="col-md-6">
                            <select name="branch" class="form-select form-select-sm">
                                <option value="">All Branches</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?= htmlspecialchars($branch) ?>" <?= $filters['branch'] === $branch ? 'selected' : '' ?>><?= htmlspecialchars($branch) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <select name="class" class="form-select form-select-sm">
                                <option value="">All Classes</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?= $class ?>" <?= $filters['class'] === $class ? 'selected' : '' ?>>Class <?= $class ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-outline-light btn-sm">Apply Filters</button>
                            <a class="btn btn-outline-secondary btn-sm" href="index.php">Reset</a>
                        </div>
                    </form>
                    <div class="table-responsive" style="max-height: 420px;">
                        <table class="table table-dark table-striped table-hover table-sm align-middle">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Branch</th>
                                    <th>Class</th>
                                    <th>Loan</th>
                                    <th>Raffle ID</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entries as $entry): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($entry['name']) ?></td>
                                        <td><?= htmlspecialchars($entry['branch']) ?></td>
                                        <td><?= htmlspecialchars($entry['branch_class']) ?></td>
                                        <td><?= htmlspecialchars($entry['loan']) ?></td>
                                        <td><?= htmlspecialchars($entry['raffle_id']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <nav class="mt-2">
                        <ul class="pagination pagination-sm">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => max(1, $page - 1)])) ?>">Previous</a>
                            </li>
                            <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $totalPages ?></span></li>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($filters, ['page' => min($totalPages, $page + 1)])) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($toast): ?>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast show text-bg-<?= htmlspecialchars($toast['type']) ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <?= htmlspecialchars($toast['message']) ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/controller.js"></script>
</body>
</html>
