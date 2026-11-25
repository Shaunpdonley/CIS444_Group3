<?php

require __DIR__ . '/includes/common.php';

$message = '';

if (posted()) {

    csrf();

    try {

        $firstName = text(
            $_POST,
            'firstName',
            100
        );

        $lastName = text(
            $_POST,
            'lastName',
            100
        );

        $email = text(
            $_POST,
            'email',
            100
        );

        $username = text(
            $_POST,
            'newUsername',
            50
        );

        $password =
            $_POST['newPassword']
            ?? '';

        $confirmPassword =
            $_POST['confirmPassword']
            ?? '';

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid email address.'
            );
        }

        if (
            !preg_match(
                '/^[A-Za-z0-9_.-]{3,50}$/',
                $username
            )
        ) {
            throw new InvalidArgumentException(
                'Use 3 to 50 letters, numbers, dots, underscores, or hyphens for the username.'
            );
        }

        if (
            !is_string($password) ||
            strpos($password, "\0") !== false ||
            !preg_match('//u', $password)
        ) {
            throw new InvalidArgumentException(
                'Please enter a valid password.'
            );
        }

        if (
            preg_match_all(
                '/./us',
                $password
            ) < 8
        ) {
            throw new InvalidArgumentException(
                'Use at least 8 characters for your password.'
            );
        }

        if (
            strlen($password) > 72
        ) {
            throw new InvalidArgumentException(
                'That password is too long. Please try a shorter one.'
            );
        }

        if (
            !is_string($confirmPassword) ||
            $password !== $confirmPassword
        ) {
            throw new InvalidArgumentException(
                'Passwords do not match.'
            );
        }

        if (
            one(
                'SELECT user_id
                 FROM users
                 WHERE username = ?
                 OR email = ?',
                [
                    $username,
                    $email
                ]
            )
        ) {
            throw new InvalidArgumentException(
                'That username or email is already in use.'
            );
        }

        $hashedPassword =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );

        try {

            sql(
                'INSERT INTO users
                (
                    first_name,
                    last_name,
                    email,
                    username,
                    password_hash
                )
                VALUES (?, ?, ?, ?, ?)',
                [
                    $firstName,
                    $lastName,
                    $email,
                    $username,
                    $hashedPassword
                ]
            );

        } catch (mysqli_sql_exception $error) {

            if (
                $error->getCode() === 1062
            ) {
                throw new InvalidArgumentException(
                    'That username or email is already in use.'
                );
            }

            throw $error;
        }

        flash(
            'Account created. You can now log in.'
        );

        redirect(
            'login.php'
        );

    } catch (InvalidArgumentException $error) {

        $message =
            $error->getMessage();

        http_response_code(422);
    }
}

head(
    'Create Account'
);

error_message(
    $message
);

echo '
<form
    id="registerForm"
    action="register.php"
    method="POST"
    class="database-panel"
>
'
. token();

$fields = [
    'firstName' => [
        'First Name',
        'text',
        100
    ],

    'lastName' => [
        'Last Name',
        'text',
        100
    ],

    'email' => [
        'Email',
        'email',
        100
    ],

    'newUsername' => [
        'Username',
        'text',
        50
    ]
];

foreach (
    $fields as $id => $field
) {

    $value =
        is_string(
            $_POST[$id]
            ?? ''
        )
            ? (
                $_POST[$id]
                ?? ''
            )
            : '';

    input(
        $id,
        $field[0],
        $value,
        $field[1],
        'required maxlength="'
        . $field[2]
        . '"'
    );
}

input(
    'newPassword',
    'Password',
    '',
    'password',
    'required minlength="8" maxlength="72" autocomplete="new-password"'
);

input(
    'confirmPassword',
    'Confirm Password',
    '',
    'password',
    'required minlength="8" maxlength="72" autocomplete="new-password"'
);

echo '
<p
    id="registerMessage"
    class="error-message"
    role="alert"
></p>

<p>
    Use at least 8 characters for your password.
</p>

<button
    class="btn"
    type="submit"
>
    Create Account
</button>

</form>

<p>
    Already have an account?
    <a href="login.php">
        Log in
    </a>
</p>
';

foot();