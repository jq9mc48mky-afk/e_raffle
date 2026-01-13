<?php
function get_db(): PDO {
    static $db = null;
    if ($db instanceof PDO) {
        return $db;
    }

    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $db = new PDO('sqlite:' . $dataDir . '/raffle.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec('PRAGMA synchronous=NORMAL');

    $db->exec('CREATE TABLE IF NOT EXISTS entries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        raffle_id TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        branch TEXT NOT NULL,
        branch_class TEXT NOT NULL,
        loan TEXT NOT NULL,
        participant_key TEXT NOT NULL,
        created_at TEXT NOT NULL
    )');

    $db->exec('CREATE TABLE IF NOT EXISTS winners (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        participant_key TEXT NOT NULL UNIQUE,
        prize_tier TEXT NOT NULL,
        prize_rank INTEGER NOT NULL,
        entry_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        branch TEXT NOT NULL,
        branch_class TEXT NOT NULL,
        loan TEXT NOT NULL,
        drawn_at TEXT NOT NULL
    )');

    $db->exec('CREATE TABLE IF NOT EXISTS broadcast_state (
        id INTEGER PRIMARY KEY CHECK (id = 1),
        status TEXT NOT NULL,
        prize_tier TEXT NOT NULL,
        winner_id INTEGER,
        updated_at TEXT NOT NULL
    )');

    $db->exec("INSERT OR IGNORE INTO broadcast_state (id, status, prize_tier, winner_id, updated_at)
              VALUES (1, 'idle', '', NULL, datetime('now'))");

    return $db;
}
