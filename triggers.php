<?php
require __DIR__ . '/includes/common.php';

$uid = user()['user_id'];
$message = '';

$categories = [
    'person',
    'place',
    'thing',
    'event',
    'emotion',
    'other'
];

$record = [
    'trigger_id' => '',
    'category' => '',
    'description' => '',
    'trigger_date' => date('Y-m-d'),
    'craving_level' => '',
    'notes' => ''
];

try {

    if (!empty($_GET['edit'])) {

        $id = text($_GET, 'edit', 20);

        $record = one(
            'SELECT *
             FROM triggers
             WHERE trigger_id = ?
             AND user_id = ?',
            [$id, $uid]
        );

        if (!$record) {
            throw new InvalidArgumentException(
                'Trigger not found.'
            );
        }
    }

    if (posted()) {

        csrf();

        $id = text(
            $_POST,
            'trigger_id',
            20,
            false
        );

        $action = choice(
            $_POST,
            'action',
            ['save', 'delete']
        );

        if ($id !== '') {

            $existing = one(
                'SELECT trigger_id
                 FROM triggers
                 WHERE trigger_id = ?
                 AND user_id = ?',
                [$id, $uid]
            );

            if (!$existing) {
                throw new InvalidArgumentException(
                    'Trigger not found.'
                );
            }
        }

        if ($action === 'delete') {

            if ($id === '') {
                throw new InvalidArgumentException(
                    'Choose a trigger to delete.'
                );
            }

            sql(
                'DELETE FROM triggers
                 WHERE trigger_id = ?
                 AND user_id = ?',
                [$id, $uid]
            );

            flash('Trigger deleted.');

        } else {

            $category = choice(
                $_POST,
                'category',
                $categories
            );

            $description = text(
                $_POST,
                'description',
                255
            );

            $date = date_value(
                $_POST,
                'trigger-date',
                true
            );

            $craving = number(
                $_POST,
                'craving',
                1,
                5
            );

            $notes = text(
                $_POST,
                'notes',
                2000,
                false
            );

            if ($id === '') {

                sql(
                    'INSERT INTO triggers
                    (
                        user_id,
                        category,
                        description,
                        trigger_date,
                        craving_level,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $uid,
                        $category,
                        $description,
                        $date,
                        $craving,
                        $notes
                    ]
                );

            } else {

                sql(
                    'UPDATE triggers
                     SET category = ?,
                         description = ?,
                         trigger_date = ?,
                         craving_level = ?,
                         notes = ?
                     WHERE trigger_id = ?
                     AND user_id = ?',
                    [
                        $category,
                        $description,
                        $date,
                        $craving,
                        $notes,
                        $id,
                        $uid
                    ]
                );
            }

            flash('Trigger saved.');
        }

        redirect('triggers.php');
    }

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();
    http_response_code(422);
}

$where = ['user_id = ?'];
$params = [$uid];

try {

    $keyword = text(
        $_GET,
        'keyword',
        500,
        false
    );

    if ($keyword !== '') {

        $where[] =
            '(description LIKE ? OR notes LIKE ?)';

        $params[] = '%' . $keyword . '%';
        $params[] = '%' . $keyword . '%';
    }

    if (
        ($_GET['search-category'] ?? '')
        !== ''
    ) {

        $where[] = 'category = ?';

        $params[] = choice(
            $_GET,
            'search-category',
            $categories
        );
    }

    if (
        ($_GET['search-date'] ?? '')
        !== ''
    ) {

        $where[] = 'trigger_date = ?';

        $params[] = date_value(
            $_GET,
            'search-date'
        );
    }

    $sort = text(
        $_GET,
        'sort',
        20,
        false
    );

    $order = [
        'oldest' =>
            'trigger_date ASC, trigger_id ASC',

        'craving' =>
            'craving_level DESC,
             trigger_date DESC'

    ][$sort] ??
        'trigger_date DESC, trigger_id DESC';

    $records = rows(
        'SELECT *
         FROM triggers
         WHERE '
        . implode(' AND ', $where)
        . '
         ORDER BY '
        . $order,
        $params
    );

} catch (InvalidArgumentException $error) {

    $message = $error->getMessage();
    $records = [];

    http_response_code(422);
}

/*
 * TRIGGERS RECORDED THROUGH DAILY CHECK-INS
 *
 * Daily Check-In trigger selections are stored separately
 * from manually entered Trigger Tracker records.
 */
$checkinTriggers = rows(
    'SELECT
        ct.checkin_trigger_id,
        ct.trigger_type,
        dc.checkin_id,
        dc.checkin_date,
        dc.mood_rating,
        dc.craving_rating,
        dc.behavior_occurred
     FROM checkin_triggers ct
     INNER JOIN daily_checkins dc
        ON dc.checkin_id = ct.checkin_id
     WHERE dc.user_id = ?
     ORDER BY
        dc.checkin_date DESC,
        ct.checkin_trigger_id DESC',
    [$uid]
);

head(
    'Trigger Tracker',
    'triggers'
);

error_message($message);

echo '<h2>'
    . (
        $record['trigger_id']
            ? 'Edit Trigger'
            : 'Add Trigger'
    )
    . '</h2>';

echo '
<form
    method="POST"
    action="triggers.php"
    class="database-panel"
>
';

echo token();

echo '
<input
    type="hidden"
    name="action"
    value="save"
>

<input
    type="hidden"
    name="trigger_id"
    value="' . h($record['trigger_id']) . '"
>
';

select(
    'category',
    'Trigger category',
    options($categories),
    $record['category'],
    true
);

input(
    'description',
    'Description',
    $record['description'],
    'text',
    'required maxlength="255"'
);

input(
    'trigger-date',
    'Date',
    $record['trigger_date'],
    'date',
    'required max="' . date('Y-m-d') . '"'
);

select(
    'craving',
    'Craving strength (1 to 5)',
    options([1, 2, 3, 4, 5]),
    $record['craving_level'],
    true
);

area(
    'notes',
    'Notes',
    $record['notes']
);

echo '
<button class="btn">'
    . (
        $record['trigger_id']
            ? 'Save Changes'
            : 'Add Trigger'
    )
    . '</button>

<a href="triggers.php">
    Cancel / Clear
</a>

</form>

<h2>Search Triggers</h2>

<form
    method="GET"
    action="triggers.php"
    class="database-panel database-grid"
>
';

input(
    'keyword',
    'Keyword',
    is_string($_GET['keyword'] ?? '')
        ? ($_GET['keyword'] ?? '')
        : ''
);

select(
    'search-category',
    'Category',
    options($categories),
    is_string($_GET['search-category'] ?? '')
        ? ($_GET['search-category'] ?? '')
        : ''
);

input(
    'search-date',
    'Date',
    is_string($_GET['search-date'] ?? '')
        ? ($_GET['search-date'] ?? '')
        : '',
    'date'
);

select(
    'sort',
    'Sort by',
    [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'craving' => 'Highest craving'
    ],
    is_string($_GET['sort'] ?? '')
        ? ($_GET['sort'] ?? '')
        : 'newest'
);

echo '
<div>
    <button class="btn">
        Search
    </button>

    <a href="triggers.php">
        Reset
    </a>
</div>

</form>

<h2>Saved Triggers</h2>
';

foreach ($records as $r) {

    echo '
    <article class="database-panel">

        <h3>'
        . h($r['description'])
        . '</h3>

        <p>'
        . h($r['trigger_date'])
        . ' | '
        . h($r['category'])
        . ' | Craving: '
        . h($r['craving_level'])
        . '/5</p>

        <p>
            Last updated:
            ' . h($r['updated_at']) . '
        </p>

        <p class="database-notes">'
        . h($r['notes'])
        . '</p>

        <div class="database-actions">

            <a
                class="secondary-btn"
                href="triggers.php?edit='
                . h($r['trigger_id'])
                . '"
            >
                Edit
            </a>

            <form
                method="POST"
                action="triggers.php"
                data-confirm="Delete this trigger?"
            >
                ' . token() . '

                <input
                    type="hidden"
                    name="action"
                    value="delete"
                >

                <input
                    type="hidden"
                    name="trigger_id"
                    value="'
                    . h($r['trigger_id'])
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
    echo '<p>No matching manually added triggers.</p>';
}

echo '
<h2>Triggers from Daily Check-Ins</h2>

<p>
    These trigger categories were recorded while completing
    Daily Check-Ins. To change one, edit the related check-in
    from Recovery History.
</p>
';

foreach ($checkinTriggers as $trigger) {

    echo '
    <article class="database-panel">

        <h3>'
        . h(ucfirst($trigger['trigger_type']))
        . '</h3>

        <p>'
        . h($trigger['checkin_date'])
        . ' | Mood: '
        . h($trigger['mood_rating'])
        . '/5 | Craving: '
        . h($trigger['craving_rating'])
        . '/5</p>

        <p>
            Behavior occurred:
            '
        . (
            (int)$trigger['behavior_occurred'] === 1
                ? 'Yes'
                : 'No'
        )
        . '
        </p>

        <div class="database-actions">

            <a
                class="secondary-btn"
                href="checkin.php?edit='
                . h($trigger['checkin_id'])
                . '"
            >
                Edit Check-In
            </a>

        </div>

    </article>
    ';
}

if (!$checkinTriggers) {
    echo '<p>No Daily Check-In triggers recorded yet.</p>';
}

foot();