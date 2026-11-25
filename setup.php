<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/includes/db.php';

try {

    $requiredTables = [
        'users',
        'daily_checkins',
        'checkin_triggers',
        'goals',
        'progress_entries',
        'triggers',
        'resources'
    ];

    echo "RecoveryTrack database check\n";
    echo "----------------------------\n";

    foreach ($requiredTables as $table) {

        $result = one(
            'SELECT COUNT(*) AS total
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
             AND TABLE_NAME = ?',
            [$table]
        );

        if ((int)$result['total'] !== 1) {
            throw new RuntimeException(
                "Missing required table: $table"
            );
        }

        echo "OK: $table\n";
    }

    echo "----------------------------\n";
    echo "Database verification completed successfully.\n";

} catch (Throwable $error) {

    fwrite(
        STDERR,
        'Setup check failed: '
        . $error->getMessage()
        . PHP_EOL
    );

    exit(1);
}