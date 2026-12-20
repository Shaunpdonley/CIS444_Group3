<?php
require dirname(__DIR__) . '/includes/common.php';
$uid = user()['user_id']; $message = '';
$filters = search_filters();
$triggerCategories = checkin_trigger_categories();
if (posted() && !search_posted()) {
    csrf();
    try {
        $id = number($_POST, 'checkin_id', 1, PHP_INT_MAX);
        owned('checkins', 'checkin_id', $id, $uid);
        sql('DELETE FROM checkins WHERE checkin_id = ? AND user_id = ?', [$id, $uid]);
        flash('Check-in deleted.'); redirect('history.php');
    } catch (InvalidArgumentException $error) { $message = $error->getMessage(); http_response_code(404); }
}
$where = ['user_id = ?']; $params = [$uid];
try {
    foreach (['mood' => 'mood', 'craving' => 'craving_level'] as $field => $column) {
        if (($filters[$field] ?? '') !== '') { $where[] = "$column = ?"; $params[] = number($filters, $field, 1, 5); }
    }
    $earliest = ($filters['earliest-date'] ?? '') !== '' ? date_value($filters, 'earliest-date') : '';
    $latest = ($filters['latest-date'] ?? '') !== '' ? date_value($filters, 'latest-date') : '';
    if ($earliest !== '' && $latest !== '' && $earliest > $latest) throw new InvalidArgumentException('The earliest date must be on or before the latest date.');
    if ($earliest !== '') { $where[] = 'date >= ?'; $params[] = $earliest; }
    if ($latest !== '') { $where[] = 'date <= ?'; $params[] = $latest; }
    $notes = text($filters, 'notes', 2000, false);
    if ($notes !== '') { $where[] = 'notes LIKE ?'; $params[] = '%' . $notes . '%'; }
    foreach ($triggerCategories as $value) if (!empty($filters[$value])) { $where[] = 'FIND_IN_SET(?, trigger_categories) > 0'; $params[] = $value; }
    $sort = text($filters, 'sort', 20, false);
    $order = ['oldest' => 'date ASC', 'mood' => 'mood DESC, date DESC', 'craving' => 'craving_level DESC, date DESC'][$sort] ?? 'date DESC';
    $records = rows('SELECT * FROM checkins WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order, $params);
} catch (InvalidArgumentException $error) { $message = $error->getMessage(); $records = []; http_response_code(422); }
head('Your Recovery History', 'history'); error_message($message);
echo '<form method="POST" action="history.php" class="database-panel database-grid">' . search_fields();
select('mood', 'Mood', options([1,2,3,4,5]), is_scalar($filters['mood'] ?? '') ? ($filters['mood'] ?? '') : '');
select('craving', 'Craving', options([1,2,3,4,5]), is_scalar($filters['craving'] ?? '') ? ($filters['craving'] ?? '') : '');
input('earliest-date', 'Earliest Date', is_string($filters['earliest-date'] ?? '') ? ($filters['earliest-date'] ?? '') : '', 'date');
input('latest-date', 'Latest Date', is_string($filters['latest-date'] ?? '') ? ($filters['latest-date'] ?? '') : '', 'date');
input('notes', 'Search notes', is_string($filters['notes'] ?? '') ? ($filters['notes'] ?? '') : '');
select('sort', 'Sort by', ['newest'=>'Newest first','oldest'=>'Oldest first','mood'=>'Highest mood','craving'=>'Highest craving'], is_string($filters['sort'] ?? '') ? ($filters['sort'] ?? '') : 'newest');
echo '<fieldset class="trigger-section"><legend>Triggers</legend>';
foreach ($triggerCategories as $value) echo '<label class="form-check"><input type="checkbox" name="' . $value . '" value="' . $value . '"' . (!empty($filters[$value]) ? ' checked' : '') . '>' . ucfirst($value) . '</label>';
echo '</fieldset><div><button class="btn">Search</button> <a href="history.php">Reset</a></div></form><p><a href="checkin.html">Add a check-in</a></p>';
foreach ($records as $record) {
    echo '<article class="database-panel"><h2>' . h($record['date']) . '</h2><p>Mood: ' . h($record['mood']) . '/5 | Craving: ' . h($record['craving_level']) . '/5 | Behavior occurred: ' . h($record['behavior_occurred']) . '</p><p>Triggers: ' . h($record['trigger_categories'] ?: 'None recorded') . '</p><p class="database-notes">' . h($record['notes']) . '</p><div class="database-actions"><a class="secondary-btn" href="checkin.php?edit=' . h($record['checkin_id']) . '">Edit</a><form method="POST" data-confirm="Delete this check-in?">' . token() . '<input type="hidden" name="checkin_id" value="' . h($record['checkin_id']) . '"><button class="btn danger">Delete</button></form></div></article>';
}
if (!$records) echo '<p>No matching check-ins.</p>';
foot();
