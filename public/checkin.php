<?php
require dirname(__DIR__) . '/includes/common.php';
$current = user();
$uid = $current['user_id'];
$message = '';
$triggerCategories = checkin_trigger_categories();
$record = ['date' => date('Y-m-d'), 'mood' => '', 'craving_level' => '', 'behavior_occurred' => '', 'trigger_categories' => '', 'notes' => ''];
$id = '';
try {
    $id = text($_GET, 'edit', 20, false);
    if ($id !== '') $record = owned('checkins', 'checkin_id', number($_GET, 'edit', 1, PHP_INT_MAX), $uid);
} catch (InvalidArgumentException $error) { http_response_code(404); exit(h($error->getMessage())); }
if (posted()) {
    csrf();
    $triggers = $_POST['trigger'] ?? [];
    $selectedTriggers = is_array($triggers) ? array_intersect(array_filter($triggers, 'is_string'), $triggerCategories) : [];
    try {
        $id = text($_POST, 'checkin_id', 20, false);
        if ($id !== '') owned('checkins', 'checkin_id', number($_POST, 'checkin_id', 1, PHP_INT_MAX), $uid);
        $date = date_value($_POST, 'date', true);
        $mood = number($_POST, 'mood', 1, 5);
        $craving = number($_POST, 'craving', 1, 5);
        $behavior = choice($_POST, 'behavior', ['yes', 'no']);
        if (!is_array($triggers) || count($triggers) > count($triggerCategories) || count($selectedTriggers) !== count($triggers)) throw new InvalidArgumentException('Choose valid trigger categories.');
        $notes = text($_POST, 'notes', 2000, false);
        if (one('SELECT checkin_id FROM checkins WHERE user_id = ? AND date = ? AND checkin_id <> ?', [$uid, $date, $id ?: 0])) throw new InvalidArgumentException('You already have a check-in on that date. Edit it from History.');
        $values = [$date, $mood, $craving, $behavior, implode(',', array_unique($selectedTriggers)), $notes];
        if ($id === '') sql('INSERT INTO checkins (date, mood, craving_level, behavior_occurred, trigger_categories, notes, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)', array_merge($values, [$uid]));
        else sql('UPDATE checkins SET date=?, mood=?, craving_level=?, behavior_occurred=?, trigger_categories=?, notes=? WHERE checkin_id=? AND user_id=?', array_merge($values, [$id, $uid]));
        flash('Check-in saved.'); redirect('history.php');
    } catch (InvalidArgumentException $error) { $message = $error->getMessage(); http_response_code(422); }
    catch (mysqli_sql_exception $error) { if ($error->getCode() !== 1062) throw $error; $message = 'You already have a check-in on that date.'; http_response_code(422); }
    $record = ['date' => is_string($_POST['date'] ?? null) ? $_POST['date'] : date('Y-m-d'), 'mood' => $_POST['mood'] ?? '', 'craving_level' => $_POST['craving'] ?? '', 'behavior_occurred' => $_POST['behavior'] ?? '', 'trigger_categories' => implode(',', $selectedTriggers), 'notes' => is_string($_POST['notes'] ?? '') ? ($_POST['notes'] ?? '') : ''];
}
head($id === '' ? 'Daily Check-In' : 'Edit Check-In', 'checkin'); error_message($message);
echo '<form id="checkinForm" method="POST" action="checkin.php" class="database-panel">' . token() . '<input type="hidden" name="checkin_id" value="' . h($id) . '">';
input('date', 'Date', $record['date'], 'date', 'required max="' . date('Y-m-d') . '"');
select('mood', 'Current mood (1 = very poor, 5 = very good)', options([1, 2, 3, 4, 5]), is_scalar($record['mood']) ? $record['mood'] : '', true);
select('craving', 'Craving level (1 = very low, 5 = very strong)', options([1, 2, 3, 4, 5]), is_scalar($record['craving_level']) ? $record['craving_level'] : '', true);
select('behavior', 'Did the behavior occur?', ['no' => 'No', 'yes' => 'Yes'], is_scalar($record['behavior_occurred']) ? $record['behavior_occurred'] : '', true);
echo '<fieldset class="trigger-section"><legend>Triggers</legend>';
foreach ($triggerCategories as $value) echo '<label class="form-check"><input type="checkbox" name="trigger[]" value="' . $value . '"' . (in_array($value, explode(',', $record['trigger_categories'])) ? ' checked' : '') . '>' . ucfirst($value) . '</label>';
echo '</fieldset>';
area('notes', 'Notes', $record['notes']);
echo '<button type="submit" class="btn">Save Check-In</button> <a href="history.html">View History</a></form>';
foot();
