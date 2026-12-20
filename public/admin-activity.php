<?php
require dirname(__DIR__) . '/includes/common.php';
user(true);

$recordsByType = [
    'account' => ['Accounts', 'users', 'date_created'],
    'checkin' => ['Check-ins', 'checkins', 'created_at'],
    'trigger' => ['Triggers', 'triggers', 'created_at'],
    'goal' => ['Goals', 'goals', 'FROM_UNIXTIME(created_at / 1000)'],
    'progress' => ['Progress updates', 'goal_progress', 'FROM_UNIXTIME(created_at / 1000)'],
    'resource' => ['Resources', 'resources', 'created_at'],
];
$events = ['created' => 'Added', 'updated' => 'Edited', 'completed' => 'Completed'];
$sorts = [
    'newest' => ['Newest date first', 'activity_day DESC, record_type, event_type'],
    'oldest' => ['Oldest date first', 'activity_day ASC, record_type, event_type'],
    'count' => ['Highest count first', 'record_count DESC, activity_day DESC, record_type, event_type'],
    'type' => ['Record type', 'record_type, activity_day DESC, event_type'],
];
$records = [];
$message = '';
$sort = 'newest';

try {
    $type = text($_GET, 'record-type', 20, false);
    if ($type !== '') choice($_GET, 'record-type', array_keys($recordsByType));
    $event = text($_GET, 'event', 20, false);
    if ($event !== '') choice($_GET, 'event', array_keys($events));
    $from = ($_GET['from'] ?? '') === '' ? '' : date_value($_GET, 'from');
    $through = ($_GET['through'] ?? '') === '' ? '' : date_value($_GET, 'through');
    if ($from !== '' && $through !== '' && $from > $through) {
        throw new InvalidArgumentException('The start date must be on or before the end date.');
    }
    if (($_GET['sort'] ?? '') !== '') $sort = choice($_GET, 'sort', array_keys($sorts));

    $queries = [];
    $params = [];
    foreach ($recordsByType as $key => [$label, $table, $creationTime]) {
        if ($type !== '' && $type !== $key) continue;
        $times = ['created' => $creationTime, 'updated' => 'updated_at'];
        if ($key === 'goal') $times['completed'] = 'completed_at';
        foreach ($times as $eventKey => $time) {
            if ($event !== '' && $event !== $eventKey) continue;
            $condition = "$time IS NOT NULL";
            if ($from !== '') $condition .= " AND DATE($time) >= ?";
            if ($through !== '') $condition .= " AND DATE($time) <= ?";
            $queries[] = "SELECT ? AS record_type, ? AS event_type, DATE($time) AS activity_day, COUNT(*) AS record_count
                FROM `$table` WHERE $condition GROUP BY DATE($time)";
            array_push($params, $label, $events[$eventKey]);
            if ($from !== '') $params[] = $from;
            if ($through !== '') $params[] = $through;
        }
    }
    if ($queries) {
        $records = rows(implode(' UNION ALL ', $queries) . ' ORDER BY ' . $sorts[$sort][1], $params);
    }
} catch (InvalidArgumentException $error) {
    $message = $error->getMessage();
    http_response_code(422);
}

head('Recorded Activity', 'admin');
error_message($message);
echo '<p><a href="admin.php">Back to Admin Dashboard</a></p><p>View daily totals from saved timestamps. Edits use each record’s latest change.</p>';
echo '<form method="GET" action="admin-activity.php" class="database-panel database-grid">';
select('record-type', 'Record type', array_map(static function ($record) { return $record[0]; }, $recordsByType), $type ?? '');
select('event', 'Activity', $events, $event ?? '');
input('from', 'From', $from ?? '', 'date');
input('through', 'Through', $through ?? '', 'date');
select('sort', 'Sort by', array_map(static function ($option) { return $option[0]; }, $sorts), $sort);
echo '<div><button class="btn">Filter Activity</button> <a href="admin-activity.php">Reset</a></div></form>';
echo '<div class="database-table-wrap"><table><thead><tr><th>Date</th><th>Record Type</th><th>Activity</th><th>Count</th></tr></thead><tbody>';
foreach ($records as $record) {
    echo '<tr><td>' . h($record['activity_day']) . '</td><td>' . h($record['record_type']) . '</td><td>'
        . h($record['event_type']) . '</td><td>' . h($record['record_count']) . '</td></tr>';
}
if (!$records) echo '<tr><td colspan="4">No matching activity.</td></tr>';
echo '</tbody></table></div>';
foot();
