<?php
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/summary.php';

$current = user();
$uid = $current['user_id'];

head(
    'Welcome Back, ' . $current['first_name'],
    'dashboard'
);

echo '<p>Here is an overview of your recovery progress.</p>';

summary_cards(
    recovery_summary($uid)
);

echo '
<p>
    Streaks count consecutive daily check-ins marked "No"
    for the behavior. Missing a day breaks the recorded streak.
</p>

<section class="database-grid">
';

$cards = [
    'checkin' => [
        'Daily Check-In',
        'Record how you are feeling today.'
    ],
    'goals' => [
        'Goals',
        'Create and manage your recovery goals.'
    ],
    'triggers' => [
        'Trigger Tracker',
        'Record situations that may affect your progress.'
    ],
    'progress' => [
        'Progress',
        'Review goal updates, check-ins, and trigger summaries.'
    ]
];

foreach ($cards as $page => $card) {

    echo '
    <article class="database-panel">

        <h2>' . h($card[0]) . '</h2>

        <p>' . h($card[1]) . '</p>

        <a
            class="btn"
            href="' . h($page) . '.php"
        >
            View ' . h($card[0]) . '
        </a>

    </article>
    ';
}

echo '
</section>

<h2>Recent Check-Ins</h2>
';

$records = rows(
    'SELECT
        checkin_date,
        mood_rating,
        craving_rating
     FROM daily_checkins
     WHERE user_id = ?
     ORDER BY checkin_date DESC
     LIMIT 5',
    [$uid]
);

foreach ($records as $record) {

    echo '
    <p>
        ' . h($record['checkin_date']) . '
        |
        Mood ' . h($record['mood_rating']) . '/5
        |
        Craving ' . h($record['craving_rating']) . '/5
    </p>
    ';
}

if (!$records) {
    echo '<p>No check-ins yet.</p>';
}

foot();