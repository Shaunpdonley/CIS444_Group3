<?php

require __DIR__ . '/includes/common.php';

if (posted()) {

    csrf();

    $_SESSION = [];

    $cookie = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => true,
            'samesite' => 'Lax'
        ]
    );

    session_destroy();

    redirect('index.html');
}

user();

head('Log Out');

echo '
<form
    method="POST"
    action="logout.php"
    class="database-panel"
>
'
. token()
. '

<p>
    Log out of RecoveryTrack?
</p>

<button
    class="btn"
    type="submit"
>
    Log Out
</button>

<a href="dashboard.php">
    Cancel
</a>

</form>
';

foot();
