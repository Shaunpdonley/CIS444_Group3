<?php
require __DIR__ . '/includes/common.php';

$uid = user()['user_id'];
$message = '';

if (posted()) {
    csrf();

    try {
        $id = number($_POST, 'checkin_id', 1, PHP_INT_MAX);

        $record = one(
            'SELECT checkin_id
             FROM daily_checkins
             WHERE checkin_id = ?
             AND user_id = ?',
            [$id, $uid]
        );

        if (!$record) {
            throw new InvalidArgumentException(
                'Check-in not found.'
            );
        }

        sql(
            'DELETE FROM daily_checkins
             WHERE checkin_id = ?
             AND user_id = ?',
            [$id, $uid]
        );

        flash('Check-in deleted.');
        redirect('history.php');

    } catch (InvalidArgumentException $error) {
        $message = $error->getMessage();
        http_response_code(404);
    }
}

$where = ['dc.user_id = ?'];
$params = [$uid];

try {

    if (($_GET['mood'] ?? '') !== '') {
        $where[] = 'dc.mood_rating = ?';
        $params[] = number(
            $_GET,
            'mood',
            1,
            5
        );
    }

    if (($_GET['craving'] ?? '') !== '') {
        $where[] = 'dc.craving_rating = ?';
        $params[] = number(
            $_GET,
            'craving',
            1,
            5
        );
    }

    if (($_GET['earliest-date'] ?? '') !== '') {
        $where[] = 'dc.checkin_date >= ?';
        $params[] = date_value(
            $_GET,
            'earliest-date'
        );
    }

    if (($_GET['latest-date'] ?? '') !== '') {
        $where[] = 'dc.checkin_date <= ?';
        $params[] = date_value(
            $_GET,
            'latest-date'
        );
    }

    $notes = text(
        $_GET,
        'notes',
        2000,
        false
    );

    if ($notes !== '') {
        $where[] = 'dc.notes LIKE ?';
        $params[] = '%' . $notes . '%';
    }

    $triggerTypes = [
        'person',
        'place',
        'thing',
        'event',
        'stress',
        'boredom'
    ];

    foreach ($triggerTypes as $trigger) {

        if (!empty($_GET[$trigger])) {

            $where[] =
                'EXISTS (
                    SELECT 1
                    FROM checkin_triggers ct
                    WHERE ct.checkin_id = dc.checkin_id
                    AND ct.trigger_type = ?
                )';

            $params[] = $trigger;
        }
    }

    $sort = text(
        $_GET,
        'sort',
        20,
        false
    );

    $order = [
        'oldest' =>
            'dc.checkin_date ASC',

        'mood' =>
            'dc.mood_rating DESC,
             dc.checkin_date DESC',

        'craving' =>
            'dc.craving_rating DESC,
             dc.checkin_date DESC'

    ][$sort] ??
        'dc.checkin_date DESC';

    $records = rows(
        'SELECT
            dc.*,
            GROUP_CONCAT(
                ct.trigger_type
                ORDER BY ct.trigger_type
                SEPARATOR ", "
            ) AS trigger_list

         FROM daily_checkins dc

         LEFT JOIN checkin_triggers ct
            ON ct.checkin_id = dc.checkin_id

         WHERE '
            . implode(' AND ', $where) .

        ' GROUP BY dc.checkin_id
          ORDER BY ' . $order,

        $params
    );

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();
    $records = [];
    http_response_code(422);
}

head(
    'Your Recovery History',
    'history'
);

error_message($message);

echo '
<form
    method="GET"
    action="history.php"
    class="database-panel database-grid"
>';

select(
    'mood',
    'Mood',
    options([1, 2, 3, 4, 5]),
    is_scalar($_GET['mood'] ?? '')
        ? ($_GET['mood'] ?? '')
        : ''
);

select(
    'craving',
    'Craving',
    options([1, 2, 3, 4, 5]),
    is_scalar($_GET['craving'] ?? '')
        ? ($_GET['craving'] ?? '')
        : ''
);

input(
    'earliest-date',
    'Earliest Date',
    is_string($_GET['earliest-date'] ?? '')
        ? ($_GET['earliest-date'] ?? '')
        : '',
    'date'
);

input(
    'latest-date',
    'Latest Date',
    is_string($_GET['latest-date'] ?? '')
        ? ($_GET['latest-date'] ?? '')
        : '',
    'date'
);

input(
    'notes',
    'Search Notes',
    is_string($_GET['notes'] ?? '')
        ? ($_GET['notes'] ?? '')
        : ''
);

select(
    'sort',
    'Sort By',
    [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'mood' => 'Highest mood',
        'craving' => 'Highest craving'
    ],
    is_string($_GET['sort'] ?? '')
        ? ($_GET['sort'] ?? '')
        : 'newest'
);

echo '
<fieldset class="trigger-section">
    <legend>Triggers</legend>
';

foreach (
    [
        'person',
        'place',
        'thing',
        'event',
        'stress',
        'boredom'
    ] as $trigger
) {

    echo '
    <label class="form-check">
        <input
            type="checkbox"
            name="' . h($trigger) . '"
            value="' . h($trigger) . '"'
            . (
                !empty($_GET[$trigger])
                    ? ' checked'
                    : ''
            )
            . '
        >
        ' . ucfirst($trigger) . '
    </label>
    ';
}

echo '
</fieldset>

<div>
    <button class="btn">
        Search
    </button>

    <a href="history.php">
        Reset
    </a>
</div>

</form>

<p>
    <a href="checkin.php">
        Add a Check-In
    </a>
</p>
';

foreach ($records as $record) {

    $behavior =
        (int)$record['behavior_occurred'] === 1
            ? 'Yes'
            : 'No';

    $triggers =
        $record['trigger_list']
            ?: 'None recorded';

    echo '
    <article class="database-panel">

        <h2>'
    . h($record['checkin_date'])
    . '</h2>

<p>
    Last updated:
    ' . h($record['updated_at']) . '
</p>

<p>
    Mood:
            ' . h($record['mood_rating']) . '/5
            |
            Craving:
            ' . h($record['craving_rating']) . '/5
            |
            Behavior occurred:
            ' . h($behavior) . '
        </p>

        <p>
            Triggers:
            ' . h($triggers) . '
        </p>

        <p class="database-notes">'
            . h($record['notes'])
            . '
        </p>

        <div class="database-actions">

            <a
                class="secondary-btn"
                href="checkin.php?edit='
                . h($record['checkin_id'])
                . '"
            >
                Edit
            </a>

            <form
                method="POST"
                action="history.php"
                data-confirm="Delete this check-in?"
            >
                ' . token() . '

                <input
                    type="hidden"
                    name="checkin_id"
                    value="'
                    . h($record['checkin_id'])
                    . '"
                >

                <button class="btn danger">
                    Delete
                </button>
            </form>

        </div>

    </article>
    ';
}

if (!$records) {
    echo '<p>No matching check-ins.</p>';
}

foot();