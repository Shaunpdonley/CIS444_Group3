<?php
// Keep internal paths and database diagnostics out of web responses.
ini_set('display_errors', '0');
require_once __DIR__ . '/db.php';
date_default_timezone_set(getenv('RECOVERYTRACK_TIMEZONE') ?: 'America/Los_Angeles');
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Multiple RecoveryTrack installations can share a hostname.
    session_name('RecoveryTrack' . substr(hash('sha256', dirname(__DIR__)), 0, 16));
    session_start(['use_strict_mode' => true, 'cookie_httponly' => true,
        'cookie_samesite' => 'Lax', 'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
}
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function h($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function redirect($url) { header('Location: ' . $url, true, 303); exit; }
function token() { return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf']) . '">'; }
function csrf($value = null)
{
    $value = $value ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($value) || !hash_equals($_SESSION['csrf'], $value)) {
        http_response_code(403);
        exit('The form expired. Reload the page and try again.');
    }
}
function user($admin = false, $json = false)
{
    static $current;
    if (!$current && !empty($_SESSION['user_id'])) {
        $current = one('SELECT user_id, first_name, last_name, username, email, role FROM users WHERE user_id = ?', [$_SESSION['user_id']]);
    }
    if (!$current) {
        unset($_SESSION['user_id'], $_SESSION['username']);
        if ($json) { http_response_code(401); header('Content-Type: application/json'); echo json_encode(['error' => 'Please log in again.']); exit; }
        redirect('login.php');
    }
    if ($admin && $current['role'] !== 'admin') { http_response_code(403); exit('Administrator access is required.'); }
    return $current;
}
function posted() { return $_SERVER['REQUEST_METHOD'] === 'POST'; }
// Searches have their own form so they cannot trigger a save or deletion.
function search_posted()
{
    return posted() && ($_POST['_search'] ?? '') === '1';
}
function search_filters()
{
    if (!search_posted()) return [];
    csrf();
    return $_POST;
}
function search_fields()
{
    return token() . '<input type="hidden" name="_search" value="1">';
}
function text($source, $key, $max, $required = true)
{
    $value = $source[$key] ?? '';
    if (!is_string($value)) throw new InvalidArgumentException('Please enter a valid ' . $key . '.');
    $value = trim($value);
    if (($required && $value === '') || strlen($value) > $max) throw new InvalidArgumentException('Please check ' . $key . ' (maximum ' . $max . ' characters).');
    return $value;
}
function number($source, $key, $min, $max)
{
    $value = $source[$key] ?? null;
    if (is_array($value) || filter_var($value, FILTER_VALIDATE_INT) === false || $value < $min || $value > $max) throw new InvalidArgumentException('Please enter a valid ' . $key . '.');
    return (int) $value;
}
function choice($source, $key, $allowed)
{
    $value = text($source, $key, 100);
    if (!in_array($value, $allowed, true)) throw new InvalidArgumentException('Please choose a valid ' . $key . '.');
    return $value;
}
function account_details($source, $usernameField = 'username')
{
    $firstName = text($source, 'firstName', 100);
    $lastName = text($source, 'lastName', 100);
    $email = text($source, 'email', 255);
    $username = text($source, $usernameField, 100);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Please enter a valid email address.');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username)) throw new InvalidArgumentException('Use 3 to 100 letters, numbers, dots, underscores, or hyphens for the username.');
    return [$firstName, $lastName, $email, $username];
}
function new_account_password($source)
{
    $password = $source['newPassword'] ?? '';
    $confirmPassword = $source['confirmPassword'] ?? '';
    if (!is_string($password) || strpos($password, "\0") !== false || !preg_match('//u', $password)) throw new InvalidArgumentException('Please enter a valid password.');
    if (preg_match_all('/./us', $password) < 8) throw new InvalidArgumentException('Use at least 8 characters for your password.');
    if (strlen($password) > 72) throw new InvalidArgumentException('That password is too long. Please try a shorter one.');
    if (!is_string($confirmPassword) || $password !== $confirmPassword) throw new InvalidArgumentException('Passwords do not match.');
    return $password;
}
function checkin_trigger_categories()
{
    return ['person', 'place', 'thing', 'event', 'stress', 'boredom'];
}
function valid_date($value)
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value && $value >= '1900-01-01';
}
function date_value($source, $key, $past = false)
{
    $value = text($source, $key, 10);
    if (!valid_date($value) || ($past && $value > date('Y-m-d'))) throw new InvalidArgumentException('Please enter a valid date, with no future activity dates.');
    return $value;
}
function flash($message) { $_SESSION['flash'] = $message; }
function head($title, $active = '')
{
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($title) . ' | RecoveryTrack</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="database.css"></head><body><nav class="navbar"><a href="index.html" class="logo">RecoveryTrack</a><ul class="nav-links">';
    if (!empty($_SESSION['user_id'])) {
        foreach (['dashboard' => 'Dashboard', 'checkin' => 'Check-In', 'history' => 'History', 'goals' => 'Goals', 'triggers' => 'Triggers', 'progress' => 'Progress', 'resources' => 'Resources'] as $file => $label) {
            echo '<li><a ' . ($file === $active ? 'aria-current="page" ' : '') . 'href="' . $file . '.html">' . $label . '</a></li>';
        }
        if (user()['role'] === 'admin') echo '<li><a href="admin.html">Admin</a></li>';
        echo '<li><a href="logout.php">Logout</a></li>';
    } else echo '<li><a href="index.html">Home</a></li><li><a href="login.html">Login</a></li><li><a href="register.html">Register</a></li>';
    echo '</ul></nav><main class="database-container"><h1>' . h($title) . '</h1>';
    if (!empty($_SESSION['flash'])) { echo '<p class="success-message" role="status">' . h($_SESSION['flash']) . '</p>'; unset($_SESSION['flash']); }
}
function foot() { echo '</main><footer>&copy; 2026 RecoveryTrack</footer><script src="database.js" defer></script></body></html>'; }
function error_message($message) { if ($message) echo '<p class="error-message" role="alert">' . h($message) . '</p>'; }
function input($id, $label, $value = '', $type = 'text', $extra = '')
{
    echo '<div class="form-group"><label for="' . h($id) . '">' . h($label) . '</label><input id="' . h($id) . '" name="' . h($id) . '" type="' . h($type) . '" value="' . h($value) . '" ' . $extra . '></div>';
}
function area($id, $label, $value = '', $max = 2000)
{
    echo '<div class="form-group"><label for="' . h($id) . '">' . h($label) . '</label><textarea id="' . h($id) . '" name="' . h($id) . '" rows="4" maxlength="' . $max . '">' . h($value) . '</textarea></div>';
}
function select($id, $label, $options, $value = '', $required = false)
{
    echo '<div class="form-group"><label for="' . h($id) . '">' . h($label) . '</label><select id="' . h($id) . '" name="' . h($id) . '"' . ($required ? ' required' : '') . '><option value="">' . ($required ? 'Choose an option' : 'All') . '</option>';
    foreach ($options as $key => $label) echo '<option value="' . h($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . h($label) . '</option>';
    echo '</select></div>';
}
function options($values) { return array_combine($values, $values); }
function owned($table, $key, $id, $uid)
{
    $allowed = ['checkins' => 'checkin_id', 'triggers' => 'trigger_id', 'goals' => 'goal_id'];
    if (($allowed[$table] ?? null) !== $key) throw new LogicException('Invalid table.');
    $row = one("SELECT * FROM `$table` WHERE `$key` = ? AND user_id = ?", [$id, $uid]);
    if (!$row) throw new InvalidArgumentException('That record was not found.');
    return $row;
}
set_exception_handler(function ($error) {
    // Database error messages can include emails, names or other submitted values.
    error_log('RecoveryTrack: ' . get_class($error) . ' (' . (int) $error->getCode() . ')');
    http_response_code(503);
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'goals-data.php') {
        header('Content-Type: application/json'); echo json_encode(['error' => 'The database is unavailable. Please check setup and try again.']);
    } else echo '<!DOCTYPE html><html lang="en"><meta charset="UTF-8"><title>RecoveryTrack</title><h1>RecoveryTrack is temporarily unavailable</h1><p>Please check the database setup or try again later.</p></html>';
});
