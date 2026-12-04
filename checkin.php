<?php

require __DIR__ . '/includes/common.php';

$current = user();
$uid = $current['user_id'];

$message = '';
$transactionStarted = false;

$record = [
    'checkin_date' => date('Y-m-d'),
    'mood_rating' => '',
    'craving_rating' => '',
    'behavior_occurred' => '',
    'notes' => ''
];

$selectedTriggers = [];

$id = text(
    $_GET,
    'edit',
    20,
    false
);


/*
 * LOAD EXISTING CHECK-IN FOR EDITING
 */
if ($id !== '') {

    $record = one(
        'SELECT *
         FROM daily_checkins
         WHERE checkin_id = ?
         AND user_id = ?',
        [
            $id,
            $uid
        ]
    );

    if (!$record) {
        http_response_code(404);
        exit('Check-in not found.');
    }

    $triggerRows = rows(
        'SELECT trigger_type
         FROM checkin_triggers
         WHERE checkin_id = ?',
        [$id]
    );

    $selectedTriggers = array_column(
        $triggerRows,
        'trigger_type'
    );
}


/*
 * SAVE CHECK-IN
 */
if (posted()) {

    csrf();

    try {

        $id = text(
            $_POST,
            'checkin_id',
            20,
            false
        );

        /*
         * Verify ownership before editing.
         */
        if ($id !== '') {

            $existing = one(
                'SELECT checkin_id
                 FROM daily_checkins
                 WHERE checkin_id = ?
                 AND user_id = ?',
                [
                    $id,
                    $uid
                ]
            );

            if (!$existing) {
                throw new InvalidArgumentException(
                    'Check-in not found.'
                );
            }
        }


        /*
         * VALIDATE FORM VALUES
         */
        $date = date_value(
            $_POST,
            'date',
            true
        );

        $mood = number(
            $_POST,
            'mood',
            1,
            5
        );

        $craving = number(
            $_POST,
            'craving',
            1,
            5
        );

        $behavior = choice(
            $_POST,
            'behavior',
            [
                'yes',
                'no'
            ]
        );

        $behaviorValue =
            $behavior === 'yes'
                ? 1
                : 0;


        /*
         * TRIGGER VALIDATION
         */
        $triggers =
            $_POST['trigger']
            ?? [];

        $allowedTriggers = [
            'person',
            'place',
            'thing',
            'event',
            'stress',
            'boredom'
        ];

        if (
            !is_array($triggers) ||
            count($triggers) > 6 ||
            array_diff(
                $triggers,
                $allowedTriggers
            )
        ) {
            throw new InvalidArgumentException(
                'Choose valid trigger categories.'
            );
        }


        /*
         * Remove duplicate trigger values.
         */
        $triggers = array_values(
            array_unique(
                $triggers
            )
        );


        /*
         * NOTES
         */
        $notes = text(
            $_POST,
            'notes',
            2000,
            false
        );


        /*
         * Only one check-in per user/date.
         */
        $duplicate = one(
            'SELECT checkin_id
             FROM daily_checkins
             WHERE user_id = ?
             AND checkin_date = ?
             AND checkin_id <> ?',
            [
                $uid,
                $date,
                $id ?: 0
            ]
        );

        if ($duplicate) {
            throw new InvalidArgumentException(
                'You already have a check-in on that date.'
            );
        }


        /*
         * START TRANSACTION
         */
        db()->begin_transaction();
        $transactionStarted = true;


        /*
         * CREATE CHECK-IN
         */
        if ($id === '') {

            sql(
                'INSERT INTO daily_checkins
                (
                    user_id,
                    checkin_date,
                    mood_rating,
                    craving_rating,
                    behavior_occurred,
                    notes
                )
                VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $uid,
                    $date,
                    $mood,
                    $craving,
                    $behaviorValue,
                    $notes
                ]
            );

            $id = db()->insert_id;


        /*
         * UPDATE CHECK-IN
         */
        } else {

            sql(
                'UPDATE daily_checkins
                 SET checkin_date = ?,
                     mood_rating = ?,
                     craving_rating = ?,
                     behavior_occurred = ?,
                     notes = ?
                 WHERE checkin_id = ?
                 AND user_id = ?',
                [
                    $date,
                    $mood,
                    $craving,
                    $behaviorValue,
                    $notes,
                    $id,
                    $uid
                ]
            );


            /*
             * Existing trigger rows are replaced
             * with the current selected values.
             */
            sql(
                'DELETE FROM checkin_triggers
                 WHERE checkin_id = ?',
                [$id]
            );
        }


        /*
         * SAVE CHECK-IN TRIGGERS
         */
        foreach (
            $triggers as $trigger
        ) {

            sql(
                'INSERT INTO checkin_triggers
                (
                    checkin_id,
                    trigger_type
                )
                VALUES (?, ?)',
                [
                    $id,
                    $trigger
                ]
            );
        }


        /*
         * COMMIT
         */
        db()->commit();
        $transactionStarted = false;

        flash(
            'Check-in saved.'
        );

        redirect(
            'history.php'
        );


    } catch (Throwable $error) {

        /*
         * Roll back only if this request
         * actually started a transaction.
         */
        if ($transactionStarted) {

            try {
                db()->rollback();
            } catch (Throwable $ignore) {
            }

            $transactionStarted = false;
        }

        $message =
            $error instanceof InvalidArgumentException
                ? $error->getMessage()
                : 'Unable to save the check-in.';

        http_response_code(422);
    }


    /*
     * Preserve submitted values if validation fails.
     */
    $record = [
        'checkin_date' =>
            $_POST['date']
            ?? date('Y-m-d'),

        'mood_rating' =>
            $_POST['mood']
            ?? '',

        'craving_rating' =>
            $_POST['craving']
            ?? '',

        'behavior_occurred' =>
            (
                $_POST['behavior']
                ?? ''
            ) === 'yes'
                ? 1
                : 0,

        'notes' =>
            $_POST['notes']
            ?? ''
    ];

    $selectedTriggers =
        is_array(
            $_POST['trigger']
            ?? null
        )
            ? $_POST['trigger']
            : [];
}


/*
 * PAGE
 */
head(
    $id === ''
        ? 'Daily Check-In'
        : 'Edit Check-In',

    'checkin'
);

error_message(
    $message
);

echo '
<form
    id="checkinForm"
    method="POST"
    action="checkin.php"
    class="database-panel"
>
';

echo token();

echo '
<input
    type="hidden"
    name="checkin_id"
    value="'
    . h($id)
    . '"
>
';


/*
 * DATE
 */
input(
    'date',
    'Date',
    $record['checkin_date'],
    'date',
    'required max="'
        . date('Y-m-d')
        . '"'
);


/*
 * MOOD
 */
select(
    'mood',
    'Current mood (1 = very poor, 5 = very good)',
    options(
        [
            1,
            2,
            3,
            4,
            5
        ]
    ),
    $record['mood_rating'],
    true
);


/*
 * CRAVING
 */
select(
    'craving',
    'Craving level (1 = very low, 5 = very strong)',
    options(
        [
            1,
            2,
            3,
            4,
            5
        ]
    ),
    $record['craving_rating'],
    true
);


/*
 * BEHAVIOR
 */
select(
    'behavior',
    'Did the behavior occur?',
    [
        'no' =>
            'No',

        'yes' =>
            'Yes'
    ],
    (string)
    $record['behavior_occurred']
        === '1'
            ? 'yes'
            : 'no',
    true
);


/*
 * TRIGGERS
 */
echo '
<fieldset class="trigger-section">

    <legend>
        Triggers
    </legend>
';

foreach (
    [
        'person',
        'place',
        'thing',
        'event',
        'stress',
        'boredom'
    ] as $value
) {

    echo '
    <label class="form-check">

        <input
            type="checkbox"
            name="trigger[]"
            value="'
            . h($value)
            . '"'
            . (
                in_array(
                    $value,
                    $selectedTriggers,
                    true
                )
                    ? ' checked'
                    : ''
            )
            . '
        >

        '
        . ucfirst(
            $value
        )
        . '

    </label>
    ';
}

echo '
</fieldset>
';


/*
 * NOTES
 */
area(
    'notes',
    'Notes',
    $record['notes']
);


/*
 * BUTTONS
 */
echo '
<button
    type="submit"
    class="btn"
>
    Save Check-In
</button>

<a href="history.php">
    View History
</a>

</form>
';

foot();