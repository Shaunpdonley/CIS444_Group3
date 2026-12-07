<?php

require __DIR__ . '/includes/common.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$message = '';

$firstName = '';
$lastName = '';
$email = '';
$username = '';

$recoveryType = '';
$recoveryStartDate = '';
$recoveryGoal = '';

$recoveryTypes = [
    'Alcohol',
    'Nicotine',
    'Opioids',
    'Stimulants',
    'Cannabis',
    'Gambling',
    'Other',
    'Prefer not to say'
];

$recoveryGoals = [
    'Abstinence',
    'Reduction',
    'Maintaining recovery',
    'Prefer not to say'
];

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
            'username',
            50
        );

        if (
            !filter_var(
                $email,
                FILTER_VALIDATE_EMAIL
            )
        ) {
            throw new InvalidArgumentException(
                'Enter a valid email address.'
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


        /*
         * RECOVERY PROFILE
         */

        $recoveryType = text(
            $_POST,
            'recoveryType',
            50,
            false
        );

        if (
            $recoveryType !== '' &&
            !in_array(
                $recoveryType,
                $recoveryTypes,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Choose a valid recovery type.'
            );
        }


        $recoveryStartDate = text(
            $_POST,
            'recoveryStartDate',
            10,
            false
        );

        if ($recoveryStartDate !== '') {

            if (
                !valid_date(
                    $recoveryStartDate
                ) ||
                $recoveryStartDate >
                    date('Y-m-d')
            ) {
                throw new InvalidArgumentException(
                    'Recovery start date must be today or an earlier valid date.'
                );
            }
        }


        $recoveryGoal = text(
            $_POST,
            'recoveryGoal',
            30,
            false
        );

        if (
            $recoveryGoal !== '' &&
            !in_array(
                $recoveryGoal,
                $recoveryGoals,
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Choose a valid recovery goal.'
            );
        }


        /*
         * PASSWORD
         */

        $password =
            $_POST['password']
            ?? '';

        $confirmPassword =
            $_POST['confirmPassword']
            ?? '';

        if (
            !is_string($password) ||
            strpos(
                $password,
                "\0"
            ) !== false ||
            !preg_match(
                '//u',
                $password
            )
        ) {
            throw new InvalidArgumentException(
                'Enter a valid password.'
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
                'That password is too long.'
            );
        }

        if (
            !is_string(
                $confirmPassword
            ) ||
            $password !==
            $confirmPassword
        ) {
            throw new InvalidArgumentException(
                'Passwords do not match.'
            );
        }


        /*
         * UNIQUE ACCOUNT CHECK
         */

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


        /*
         * CREATE ACCOUNT
         */

        $passwordHash =
            password_hash(
                $password,
                PASSWORD_DEFAULT
            );

        sql(
            'INSERT INTO users
            (
                first_name,
                last_name,
                email,
                username,
                password_hash,
                recovery_type,
                recovery_start_date,
                recovery_goal
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $firstName,
                $lastName,
                $email,
                $username,
                $passwordHash,
                $recoveryType !== ''
                    ? $recoveryType
                    : null,
                $recoveryStartDate !== ''
                    ? $recoveryStartDate
                    : null,
                $recoveryGoal !== ''
                    ? $recoveryGoal
                    : null
            ]
        );

        flash(
            'Account created. Log in to continue.'
        );

        redirect('login.php');

    } catch (
        InvalidArgumentException $error
    ) {

        $message =
            $error->getMessage();

        http_response_code(422);

    } catch (
        mysqli_sql_exception $error
    ) {

        if (
            $error->getCode() !== 1062
        ) {
            throw $error;
        }

        $message =
            'That username or email is already in use.';

        http_response_code(422);
    }
}


head('Create Account');

error_message($message);

echo '
<p>
    Create your RecoveryTrack account.
    Recovery profile questions are optional
    and can help personalize your experience.
</p>

<form
    method="POST"
    action="register.php"
    class="database-panel"
>
'
. token()
. '
';


input(
    'firstName',
    'First Name',
    $firstName,
    'text',
    'required maxlength="100" autocomplete="given-name"'
);


input(
    'lastName',
    'Last Name',
    $lastName,
    'text',
    'required maxlength="100" autocomplete="family-name"'
);


input(
    'email',
    'Email',
    $email,
    'email',
    'required maxlength="100" autocomplete="email"'
);


input(
    'username',
    'Username',
    $username,
    'text',
    'required minlength="3" maxlength="50" autocomplete="username"'
);


echo '
<hr>

<h2>
    Recovery Profile
</h2>

<p>
    These questions are optional.
    You may choose not to disclose
    recovery information.
</p>
';


select(
    'recoveryType',
    'What are you working on in your recovery?',
    array_combine(
        $recoveryTypes,
        $recoveryTypes
    ),
    $recoveryType
);


input(
    'recoveryStartDate',
    'Recovery Start Date (optional)',
    $recoveryStartDate,
    'date',
    'max="' . h(date('Y-m-d')) . '"'
);


select(
    'recoveryGoal',
    'Recovery Goal',
    array_combine(
        $recoveryGoals,
        $recoveryGoals
    ),
    $recoveryGoal
);


echo '
<hr>

<h2>
    Account Security
</h2>
';


input(
    'password',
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
<p>
    Passwords must contain at least
    8 characters.
</p>

<button
    class="btn"
    type="submit"
>
    Create Account
</button>

<p>
    Already have an account?
    <a href="login.php">
        Log In
    </a>
</p>

</form>
';

foot();