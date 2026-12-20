<?php
// Run after setup. Check the schema without printing or changing any user data.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/includes/db.php';

try {
    $tables = [
        'users' => 'user_id, username, password, role, updated_at',
        'checkins' => 'checkin_id, user_id, mood, craving_level, trigger_categories, updated_at',
        'triggers' => 'trigger_id, user_id, category, description, updated_at',
        'goals' => 'goal_id, user_id, goal_title, target_amount, completed_at',
        'goal_progress' => 'entry_id, goal_id, amount, updated_at',
        'resources' => 'resource_id, title, category, link, phone, updated_at',
    ];
    foreach ($tables as $table => $columns) {
        // Table and column names come exclusively from the list above.
        rows("SELECT $columns FROM `$table` LIMIT 0");
    }
    $probe = one('SELECT ? AS result', ['connected']);
    if (($probe['result'] ?? '') !== 'connected') {
        throw new RuntimeException('Could not read a prepared query.');
    }
    echo "Database connection and six table checks passed.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Check failed. Check the PHP MySQLi extension, connection settings and setup.php.\n");
    exit(1);
}
