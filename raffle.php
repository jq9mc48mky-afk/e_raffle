<?php
require_once __DIR__ . '/db.php';

const BRANCH_CLASSES = [
    'Manila' => 'A',
    'Cavite' => 'A',
    'Zamboanga' => 'A',
    'Davao' => 'A',
    'Cebu' => 'B',
    'Zambales' => 'B',
    'Palawan' => 'B',
    'Bicol' => 'B',
    'Quezon City' => 'B',
    'La Union' => 'B',
    'Taguig' => 'B',
];

const PRIZE_ORDER = ['consolation', 'minor', 'major_b', 'major_a', 'grand'];

const PRIZES = [
    'consolation' => ['label' => 'Consolation Prize', 'quota' => 20, 'rank' => 1, 'class' => 'all'],
    'minor' => ['label' => 'Minor Prize', 'quota' => 20, 'rank' => 2, 'class' => 'all'],
    'major_b' => ['label' => 'Major Prize - Class B', 'quota' => 4, 'rank' => 3, 'class' => 'B'],
    'major_a' => ['label' => 'Major Prize - Class A', 'quota' => 6, 'rank' => 3, 'class' => 'A'],
    'grand' => ['label' => 'Grand Prize', 'quota' => 1, 'rank' => 4, 'class' => 'all'],
];

function normalize_value(string $value): string {
    return strtoupper(trim(preg_replace('/\s+/', ' ', $value)));
}

function branch_class(string $branch): string {
    return BRANCH_CLASSES[$branch] ?? 'B';
}

function participant_key(string $name, string $branch, string $loan): string {
    return hash('sha256', normalize_value($name) . '|' . normalize_value($branch) . '|' . normalize_value($loan));
}

function prize_counts(PDO $db): array {
    $counts = array_fill_keys(array_keys(PRIZES), 0);
    $stmt = $db->query('SELECT prize_tier, COUNT(*) as total FROM winners GROUP BY prize_tier');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (isset($counts[$row['prize_tier']])) {
            $counts[$row['prize_tier']] = (int) $row['total'];
        }
    }
    return $counts;
}

function is_grand_drawn(PDO $db): bool {
    $stmt = $db->prepare('SELECT COUNT(*) FROM winners WHERE prize_tier = ?');
    $stmt->execute(['grand']);
    return (int) $stmt->fetchColumn() > 0;
}

function draw_allowed(PDO $db, string $tier): array {
    if (!isset(PRIZES[$tier])) {
        return [false, 'Unknown prize tier.'];
    }

    $counts = prize_counts($db);
    $grandDrawn = is_grand_drawn($db);

    if ($counts[$tier] >= PRIZES[$tier]['quota']) {
        return [false, 'Quota already met for this prize tier.'];
    }

    $tierIndex = array_search($tier, PRIZE_ORDER, true);
    foreach (PRIZE_ORDER as $index => $lowerTier) {
        if ($index >= $tierIndex) {
            break;
        }
        if ($counts[$lowerTier] < PRIZES[$lowerTier]['quota']) {
            return [false, 'Lower-tier prizes must be completed before drawing this prize.'];
        }
    }

    if (in_array($tier, ['consolation', 'minor'], true) && $grandDrawn) {
        return [true, null];
    }

    return [true, null];
}

function entries_remaining(PDO $db, ?string $classFilter = null, bool $excludeWinners = true): int {
    $sql = 'SELECT COUNT(*) FROM entries';
    $params = [];
    $where = [];

    if ($classFilter && $classFilter !== 'all') {
        $where[] = 'branch_class = ?';
        $params[] = $classFilter;
    }

    if ($excludeWinners) {
        $where[] = 'participant_key NOT IN (SELECT participant_key FROM winners)';
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function draw_winner(PDO $db, string $tier): array {
    if (!isset(PRIZES[$tier])) {
        return [null, 'Unknown prize tier.'];
    }

    [$allowed, $reason] = draw_allowed($db, $tier);
    if (!$allowed) {
        return [null, $reason];
    }

    $prize = PRIZES[$tier];
    $classFilter = $prize['class'];
    $excludeWinners = in_array($tier, ['consolation', 'minor'], true);

    $attempts = 0;
    while ($attempts < 50) {
        $attempts++;
        $query = 'SELECT * FROM entries';
        $params = [];
        $conditions = [];

        if ($classFilter !== 'all') {
            $conditions[] = 'branch_class = ?';
            $params[] = $classFilter;
        }

        if ($excludeWinners) {
            $conditions[] = 'participant_key NOT IN (SELECT participant_key FROM winners)';
        }

        if ($conditions) {
            $query .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $query .= ' ORDER BY RANDOM() LIMIT 1';
        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $entry = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$entry) {
            return [null, 'No eligible entries remaining for this draw.'];
        }

        $existingStmt = $db->prepare('SELECT * FROM winners WHERE participant_key = ?');
        $existingStmt->execute([$entry['participant_key']]);
        $existingWinner = $existingStmt->fetch(PDO::FETCH_ASSOC);

        if ($existingWinner) {
            if ((int) $existingWinner['prize_rank'] === (int) $prize['rank']) {
                continue;
            }
            if ((int) $existingWinner['prize_rank'] > (int) $prize['rank']) {
                continue;
            }

            $updateStmt = $db->prepare('UPDATE winners SET prize_tier = ?, prize_rank = ?, entry_id = ?, name = ?, branch = ?, branch_class = ?, loan = ?, drawn_at = datetime("now") WHERE participant_key = ?');
            $updateStmt->execute([
                $tier,
                $prize['rank'],
                $entry['id'],
                $entry['name'],
                $entry['branch'],
                $entry['branch_class'],
                $entry['loan'],
                $entry['participant_key'],
            ]);
        } else {
            $insertStmt = $db->prepare('INSERT INTO winners (participant_key, prize_tier, prize_rank, entry_id, name, branch, branch_class, loan, drawn_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime("now"))');
            $insertStmt->execute([
                $entry['participant_key'],
                $tier,
                $prize['rank'],
                $entry['id'],
                $entry['name'],
                $entry['branch'],
                $entry['branch_class'],
                $entry['loan'],
            ]);
        }

        $winnerStmt = $db->prepare('SELECT * FROM winners WHERE participant_key = ?');
        $winnerStmt->execute([$entry['participant_key']]);
        $winner = $winnerStmt->fetch(PDO::FETCH_ASSOC);

        return [$winner, null];
    }

    return [null, 'Unable to find a unique winner after multiple attempts.'];
}

function fetch_winners(PDO $db): array {
    $stmt = $db->query('SELECT * FROM winners ORDER BY prize_rank DESC, drawn_at DESC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function broadcast_state(PDO $db): array {
    $stmt = $db->query('SELECT * FROM broadcast_state WHERE id = 1');
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function update_broadcast(PDO $db, string $status, string $tier, ?int $winnerId): void {
    $stmt = $db->prepare('UPDATE broadcast_state SET status = ?, prize_tier = ?, winner_id = ?, updated_at = datetime("now") WHERE id = 1');
    $stmt->execute([$status, $tier, $winnerId]);
}
