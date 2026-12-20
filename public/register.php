<?php
require dirname(__DIR__) . '/includes/common.php';
$message = '';
if (posted()) {
    csrf();
    try {
        [$firstName, $lastName, $email, $username] = account_details($_POST, 'newUsername');
        $password = new_account_password($_POST);
        if (one('SELECT user_id FROM users WHERE username = ? OR email = ?', [$username, $email])) throw new InvalidArgumentException('That username or email is already in use.');
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        try { sql('INSERT INTO users (first_name, last_name, email, username, password) VALUES (?, ?, ?, ?, ?)', [$firstName, $lastName, $email, $username, $hashedPassword]); }
        catch (mysqli_sql_exception $error) { if ($error->getCode() === 1062) throw new InvalidArgumentException('That username or email is already in use.'); throw $error; }
        flash('Account created. You can now log in.');
        redirect('login.php');
    } catch (InvalidArgumentException $error) { $message = $error->getMessage(); http_response_code(422); }
}
head('Create Account'); error_message($message);
echo '<form id="registerForm" action="register.php" method="POST" class="database-panel">' . token();
foreach (['firstName' => 'First Name', 'lastName' => 'Last Name', 'email' => 'Email', 'newUsername' => 'Username'] as $id => $label) {
    $value = is_string($_POST[$id] ?? '') ? ($_POST[$id] ?? '') : '';
    input($id, $label, $value, $id === 'email' ? 'email' : 'text', 'required maxlength="' . ($id === 'email' ? '255' : '100') . '"');
}
input('newPassword', 'Password', '', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"');
input('confirmPassword', 'Confirm Password', '', 'password', 'required minlength="8" maxlength="72" autocomplete="new-password"');
echo '<p id="registerMessage" class="error-message" role="alert"></p><p>Use at least 8 characters for your password.</p><button class="btn" type="submit">Create Account</button></form>';
foot();
