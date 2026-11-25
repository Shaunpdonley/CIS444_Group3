<?php

require __DIR__ . '/includes/common.php';

$message = '';

if (posted()) {

    csrf();

    unset(
        $_SESSION['user_id'],
        $_SESSION['username']
    );

    try {

        $username = text(
            $_POST,
            'username',
            50
        );

        $password =
            $_POST['password']
            ?? '';

        if (
            !is_string($password) ||
            $password === '' ||
            strlen($password) > 4096
        ) {
            throw new InvalidArgumentException(
                'Please enter your password.'
            );
        }

        $matches = rows(
            'SELECT
                user_id,
                username,
                password_hash,
                role
             FROM users
             WHERE username = ?
             LIMIT 2',
            [$username]
        );

        $record =
            count($matches) === 1
                ? $matches[0]
                : null;

        /*
         * Use a dummy password hash even when the user
         * does not exist. This keeps the login check
         * closer to the same timing for valid and
         * invalid usernames.
         */
        $hash =
            $record['password_hash']
            ??
            '$2y$12$Zx0XIeRxqriX/cKEm93K4uhHxAc07qZQovjs48Z8f1enygrrYQ9TO';

        $valid =
            password_verify(
                $password,
                $hash
            );

        if (
            !$record ||
            !$valid
        ) {
            throw new InvalidArgumentException(
                'Invalid username or password.'
            );
        }

        if (
            !session_regenerate_id(true)
        ) {
            throw new RuntimeException(
                'Session could not be renewed.'
            );
        }

        $_SESSION = [
            'user_id' =>
                (int) $record['user_id'],

            'username' =>
                $record['username'],

            'csrf' =>
                bin2hex(
                    random_bytes(32)
                )
        ];

        redirect(
            'dashboard.php'
        );

    } catch (InvalidArgumentException $error) {

        $message =
            $error->getMessage();

        http_response_code(422);
    }
}

head(
    'Welcome Back'
);

error_message(
    $message
);

echo '
<form
    id="loginForm"
    action="login.php"
    method="POST"
    class="database-panel"
>
'
. token();

input(
    'username',
    'Username',
    is_string(
        $_POST['username']
        ?? ''
    )
        ? (
            $_POST['username']
            ?? ''
        )
        : '',
    'text',
    'required maxlength="50" autocomplete="username"'
);

input(
    'password',
    'Password',
    '',
    'password',
    'required autocomplete="current-password"'
);

echo '
<p
    id="loginMessage"
    class="error-message"
    role="alert"
></p>

<button
    type="submit"
    class="btn"
>
    Login
</button>

</form>

<p>
    <a href="register.php">
        Create an account
    </a>
</p>
';

foot();