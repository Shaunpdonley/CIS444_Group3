<?php

require __DIR__ . '/includes/common.php';

header('Content-Type: application/json; charset=UTF-8');

$current = user(false, true);
$uid = $current['user_id'];


/*
 * Return the current goal/progress data
 * for the logged-in user.
 */
function goal_state($uid)
{
    $goals = [];
    $entries = [];

    foreach (
        rows(
            'SELECT *
             FROM goals
             WHERE user_id = ?
             ORDER BY created_at, goal_id',
            [$uid]
        ) as $g
    ) {
        $goals[] = [
            'id' => (string) $g['goal_id'],
            'title' => $g['title'],
            'category' => $g['category'],
            'target' => (int) $g['target_amount'],
            'unit' => $g['unit'],
            'dueDate' => $g['target_date'],
            'notes' => $g['notes'] ?? '',
            'createdAt' => strtotime($g['created_at']) * 1000,
            'completedAt' =>
                $g['completed_at']
                    ? strtotime($g['completed_at']) * 1000
                    : null,
            'sample' => false
        ];
    }

    foreach (
        rows(
            'SELECT p.*
             FROM progress_entries p
             JOIN goals g
               ON g.goal_id = p.goal_id
             WHERE g.user_id = ?
             ORDER BY p.created_at, p.progress_id',
            [$uid]
        ) as $e
    ) {
        $entries[] = [
            'id' => (string) $e['progress_id'],
            'goalId' => (string) $e['goal_id'],
            'amount' => (int) $e['amount_completed'],
            'date' => $e['progress_date'],
            'notes' => $e['notes'] ?? '',
            'createdAt' => strtotime($e['created_at']) * 1000
        ];
    }

    return [
        'version' => 1,
        'goals' => $goals,
        'entries' => $entries
    ];
}


/*
 * Recalculate whether a goal has been completed.
 *
 * If total progress is equal to or greater than
 * the target, completed_at receives a timestamp.
 *
 * If progress later falls below the target,
 * completed_at is cleared.
 */
function update_goal_completion($goalId, $uid)
{
    $goal = one(
        'SELECT
            g.goal_id,
            g.target_amount,
            COALESCE(
                SUM(p.amount_completed),
                0
            ) AS total_progress
         FROM goals g
         LEFT JOIN progress_entries p
           ON p.goal_id = g.goal_id
         WHERE g.goal_id = ?
         AND g.user_id = ?
         GROUP BY
            g.goal_id,
            g.target_amount',
        [
            $goalId,
            $uid
        ]
    );

    if (!$goal) {
        return;
    }

    $completed =
        (int) $goal['total_progress']
        >=
        (int) $goal['target_amount'];

    if ($completed) {

        /*
         * COALESCE preserves the original
         * completion date if the goal was
         * already completed.
         */
        sql(
            'UPDATE goals
             SET completed_at =
                COALESCE(
                    completed_at,
                    CURRENT_TIMESTAMP
                )
             WHERE goal_id = ?
             AND user_id = ?',
            [
                $goalId,
                $uid
            ]
        );

    } else {

        sql(
            'UPDATE goals
             SET completed_at = NULL
             WHERE goal_id = ?
             AND user_id = ?',
            [
                $goalId,
                $uid
            ]
        );
    }
}


try {

    if (posted()) {

        $payload = json_decode(
            file_get_contents('php://input'),
            true
        );

        if (!is_array($payload)) {
            throw new InvalidArgumentException(
                'Invalid request.'
            );
        }

        csrf(
            $payload['csrf_token'] ?? ''
        );

        $action = choice(
            $payload,
            'action',
            [
                'save_goal',
                'delete_goal',
                'save_entry',
                'delete_entry',
                'samples'
            ]
        );

        db()->begin_transaction();


        /*
         * CREATE / UPDATE GOAL
         */
        if ($action === 'save_goal') {

            $id = text(
                $payload,
                'id',
                20,
                false
            );

            if ($id !== '') {

                $goal = one(
                    'SELECT goal_id
                     FROM goals
                     WHERE goal_id = ?
                     AND user_id = ?',
                    [
                        $id,
                        $uid
                    ]
                );

                if (!$goal) {
                    throw new InvalidArgumentException(
                        'Goal not found.'
                    );
                }
            }

            $title = text(
                $payload,
                'title',
                80
            );

            $category = choice(
                $payload,
                'category',
                [
                    'Wellness',
                    'Support',
                    'Healthy habits',
                    'Personal'
                ]
            );

            $target = number(
                $payload,
                'target',
                1,
                10000
            );

            $unit = text(
                $payload,
                'unit',
                30
            );

            $due = date_value(
                $payload,
                'dueDate'
            );

            $notes = text(
                $payload,
                'notes',
                500,
                false
            );

            if ($id === '') {

                sql(
                    'INSERT INTO goals
                    (
                        user_id,
                        title,
                        category,
                        target_amount,
                        unit,
                        target_date,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $uid,
                        $title,
                        $category,
                        $target,
                        $unit,
                        $due,
                        $notes
                    ]
                );

                $newGoalId = db()->insert_id;

                update_goal_completion(
                    $newGoalId,
                    $uid
                );

            } else {

                sql(
                    'UPDATE goals
                     SET title = ?,
                         category = ?,
                         target_amount = ?,
                         unit = ?,
                         target_date = ?,
                         notes = ?
                     WHERE goal_id = ?
                     AND user_id = ?',
                    [
                        $title,
                        $category,
                        $target,
                        $unit,
                        $due,
                        $notes,
                        $id,
                        $uid
                    ]
                );

                /*
                 * Editing the target amount can
                 * change whether the goal counts
                 * as completed.
                 */
                update_goal_completion(
                    (int) $id,
                    $uid
                );
            }


        /*
         * DELETE GOAL
         */
        } elseif (
            $action === 'delete_goal'
        ) {

            $id = number(
                $payload,
                'id',
                1,
                PHP_INT_MAX
            );

            $goal = one(
                'SELECT goal_id
                 FROM goals
                 WHERE goal_id = ?
                 AND user_id = ?',
                [
                    $id,
                    $uid
                ]
            );

            if (!$goal) {
                throw new InvalidArgumentException(
                    'Goal not found.'
                );
            }

            sql(
                'DELETE FROM goals
                 WHERE goal_id = ?
                 AND user_id = ?',
                [
                    $id,
                    $uid
                ]
            );


        /*
         * CREATE / UPDATE PROGRESS ENTRY
         */
        } elseif (
            $action === 'save_entry'
        ) {

            $id = text(
                $payload,
                'id',
                20,
                false
            );

            $goalId = number(
                $payload,
                'goalId',
                1,
                PHP_INT_MAX
            );

            $goal = one(
                'SELECT goal_id
                 FROM goals
                 WHERE goal_id = ?
                 AND user_id = ?',
                [
                    $goalId,
                    $uid
                ]
            );

            if (!$goal) {
                throw new InvalidArgumentException(
                    'Goal not found.'
                );
            }

            if ($id !== '') {

                $entry = one(
                    'SELECT
                        p.progress_id,
                        p.goal_id
                     FROM progress_entries p
                     JOIN goals g
                       ON g.goal_id = p.goal_id
                     WHERE p.progress_id = ?
                     AND g.user_id = ?',
                    [
                        $id,
                        $uid
                    ]
                );

                if (
                    !$entry ||
                    (int) $entry['goal_id']
                    !== $goalId
                ) {
                    throw new InvalidArgumentException(
                        'Progress update not found.'
                    );
                }
            }

            $amount = number(
                $payload,
                'amount',
                1,
                10000
            );

            $date = date_value(
                $payload,
                'date',
                true
            );

            $notes = text(
                $payload,
                'notes',
                500,
                false
            );

            if ($id === '') {

                sql(
                    'INSERT INTO progress_entries
                    (
                        goal_id,
                        user_id,
                        amount_completed,
                        progress_date,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?)',
                    [
                        $goalId,
                        $uid,
                        $amount,
                        $date,
                        $notes
                    ]
                );

            } else {

                sql(
                    'UPDATE progress_entries
                     SET amount_completed = ?,
                         progress_date = ?,
                         notes = ?
                     WHERE progress_id = ?
                     AND user_id = ?',
                    [
                        $amount,
                        $date,
                        $notes,
                        $id,
                        $uid
                    ]
                );
            }

            /*
             * Recalculate completion every time
             * progress is added or edited.
             */
            update_goal_completion(
                $goalId,
                $uid
            );


        /*
         * DELETE PROGRESS ENTRY
         */
        } elseif (
            $action === 'delete_entry'
        ) {

            $id = number(
                $payload,
                'id',
                1,
                PHP_INT_MAX
            );

            /*
             * Keep goal_id before deleting the
             * progress record so the goal can
             * be recalculated afterward.
             */
            $entry = one(
                'SELECT
                    progress_id,
                    goal_id
                 FROM progress_entries
                 WHERE progress_id = ?
                 AND user_id = ?',
                [
                    $id,
                    $uid
                ]
            );

            if (!$entry) {
                throw new InvalidArgumentException(
                    'Progress update not found.'
                );
            }

            sql(
                'DELETE FROM progress_entries
                 WHERE progress_id = ?
                 AND user_id = ?',
                [
                    $id,
                    $uid
                ]
            );

            update_goal_completion(
                (int) $entry['goal_id'],
                $uid
            );


        /*
         * CREATE SAMPLE GOALS
         */
        } elseif (
            $action === 'samples'
        ) {

            if (
                one(
                    'SELECT goal_id
                     FROM goals
                     WHERE user_id = ?
                     LIMIT 1',
                    [$uid]
                )
            ) {
                throw new InvalidArgumentException(
                    'Sample goals are available only when your goal list is empty.'
                );
            }

            $samples = [
                [
                    'Go for a walk',
                    'Wellness',
                    5,
                    'walks',
                    2
                ],
                [
                    'Attend support meetings',
                    'Support',
                    3,
                    'meetings',
                    1
                ],
                [
                    'Write in my journal',
                    'Healthy habits',
                    3,
                    'entries',
                    3
                ]
            ];

            foreach (
                $samples as $sample
            ) {

                sql(
                    'INSERT INTO goals
                    (
                        user_id,
                        title,
                        category,
                        target_amount,
                        unit,
                        target_date,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $uid,
                        $sample[0],
                        $sample[1],
                        $sample[2],
                        $sample[3],
                        date('Y-m-d'),
                        'Sample goal for practice.'
                    ]
                );

                $goalId =
                    db()->insert_id;

                sql(
                    'INSERT INTO progress_entries
                    (
                        goal_id,
                        user_id,
                        amount_completed,
                        progress_date,
                        notes
                    )
                    VALUES (?, ?, ?, ?, ?)',
                    [
                        $goalId,
                        $uid,
                        $sample[4],
                        date('Y-m-d'),
                        'Sample progress update.'
                    ]
                );

                /*
                 * The third sample reaches its
                 * target immediately, so this
                 * records completed_at.
                 */
                update_goal_completion(
                    $goalId,
                    $uid
                );
            }
        }

        db()->commit();

    } elseif (
        $_SERVER['REQUEST_METHOD']
        !== 'GET'
    ) {

        http_response_code(405);

        header(
            'Allow: GET, POST'
        );

        echo json_encode([
            'error' =>
                'Use GET or POST.'
        ]);

        exit;
    }

    echo json_encode([
        'data' =>
            goal_state($uid),

        'csrf_token' =>
            $_SESSION['csrf']
    ]);

} catch (
    InvalidArgumentException $error
) {

    if (posted()) {
        db()->rollback();
    }

    http_response_code(422);

    echo json_encode([
        'error' =>
            $error->getMessage()
    ]);
}