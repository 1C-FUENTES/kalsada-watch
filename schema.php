<?php
// Adds the extra columns the workflow pages need, if they are not there yet.
// Safe to include on every page: it only changes the table once.
function kw_ensure_schema(PDO $pdo): void
{
    static $done = false;
    if ($done) { return; }
    $done = true;

    $columns = [
        'photo_path'        => 'VARCHAR(255) NULL AFTER description',
        'verified_at'       => 'DATETIME NULL',
        'repair_started_at' => 'DATETIME NULL',
        'completed_at'      => 'DATETIME NULL',
    ];
    $existing = $pdo->query('SHOW COLUMNS FROM reports')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $name => $definition) {
        if (!in_array($name, $existing, true)) {
            $pdo->exec("ALTER TABLE reports ADD COLUMN $name $definition");
        }
    }
}
