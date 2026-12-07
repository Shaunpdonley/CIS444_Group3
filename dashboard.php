<?php

require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/summary.php';

$current = user();
$uid = $current['user_id'];


/*
 * RECENT CHECK-INS
 */
$checkins = rows(
    'SELECT
        checkin_date,
        mood_rating,
        craving_rating,
        behavior_occurred,
        updated_at
     FROM daily_checkins
     WHERE user_id = ?
     ORDER BY checkin_date DESC,
              checkin_id DESC
     LIMIT 5',
    [$uid]
);


/*
 * ACTIVE / RECENT GOALS
 */
$goals = rows(
    'SELECT
        g.goal_id,
        g.title,
        g.target_amount,
        g.unit,
        g.target_date,
        g.completed_at,
        COALESCE(
            SUM(p.amount_completed),
            0
        ) AS completed_amount
     FROM goals g
     LEFT JOIN progress_entries p
       ON p.goal_id = g.goal_id
       AND p.user_id = g.user_id
     WHERE g.user_id = ?
     GROUP BY
        g.goal_id,
        g.title,
        g.target_amount,
        g.unit,
        g.target_date,
        g.completed_at
     ORDER BY
        g.completed_at IS NOT NULL,
        g.target_date ASC,
        g.goal_id DESC
     LIMIT 3',
    [$uid]
);


/*
 * RECENT TRIGGERS
 */
$triggers = rows(
    'SELECT
        trigger_date,
        category,
        description,
        craving_level
     FROM triggers
     WHERE user_id = ?
     ORDER BY trigger_date DESC,
              trigger_id DESC
     LIMIT 3',
    [$uid]
);


/*
 * RECOVERY PROFILE
 */
$recoveryType =
    $current['recovery_type']
    ?? null;

$recoveryStartDate =
    $current['recovery_start_date']
    ?? null;

$recoveryGoal =
    $current['recovery_goal']
    ?? null;


/*
 * PAGE HEADER
 */
head(
    'Welcome Back, ' . $current['first_name'],
    'dashboard'
);


/*
 * DASHBOARD INTRO
 */
echo '
<section class="database-panel">

    <p>
        Welcome back,
        <strong>'
        . h($current['first_name'])
        . '</strong>.
    </p>

    <p>
        Recovery is built one step at a time.
        Use your dashboard to check in,
        review your progress, and keep track
        of what is helping you move forward.
    </p>

    <div>

        <a
            class="btn"
            href="checkin.php"
        >
            Complete Today\'s Check-In
        </a>

        <a
            href="triggers.php"
        >
            Log a Trigger
        </a>

    </div>

</section>
';


/*
 * RECOVERY PROFILE
 */
if (
    $recoveryType ||
    $recoveryStartDate ||
    $recoveryGoal
) {

    echo '
    <section class="database-panel">

        <h2>
            Your Recovery Profile
        </h2>
    ';

    if ($recoveryType) {

        echo '
        <p>
            <strong>
                Working on:
            </strong>

            '
            . h($recoveryType)
            . '
        </p>
        ';
    }

    if ($recoveryGoal) {

        echo '
        <p>
            <strong>
                Recovery goal:
            </strong>

            '
            . h($recoveryGoal)
            . '
        </p>
        ';
    }

    if ($recoveryStartDate) {

        $start =
            new DateTimeImmutable(
                $recoveryStartDate
            );

        $today =
            new DateTimeImmutable(
                date('Y-m-d')
            );

        $days =
            $start <= $today
                ? $start->diff($today)->days
                : 0;

        echo '
        <p>
            <strong>
                Recovery start date:
            </strong>

            '
            . h($recoveryStartDate)
            . '
        </p>

        <p>
            <strong>
                Days since start:
            </strong>

            '
            . h($days)
            . '
        </p>
        ';
    }

    echo '
    </section>
    ';
}


/*
 * RECOVERY OVERVIEW
 */
echo '
<h2>
    Recovery Overview
</h2>

<p>
    A quick look at your recent recovery activity.
</p>
';

summary_cards(
    recovery_summary($uid)
);

echo '
<p>
    Streaks count consecutive daily check-ins
    marked "No" for the behavior.
    Missing a day breaks the recorded streak.
</p>
';


/*
 * QUICK ACTIONS
 */
echo '
<h2>
    What Would You Like to Do?
</h2>

<section class="database-grid">
';

$actions = [

    'checkin' => [
        'Daily Check-In',
        'Record your mood, cravings, behavior, and how your day is going.',
        'Check In'
    ],

    'triggers' => [
        'Trigger Tracker',
        'Record people, places, situations, or emotions that may affect your recovery.',
        'Log a Trigger'
    ],

    'goals' => [
        'Recovery Goals',
        'Create measurable goals and focus on the next step in your recovery.',
        'Manage Goals'
    ],

    'progress' => [
        'My Progress',
        'Record goal updates and see how much progress you have made.',
        'View Progress'
    ]
];

foreach (
    $actions as
    $page => $action
) {

    echo '
    <article class="database-panel">

        <h3>'
        . h($action[0])
        . '</h3>

        <p>'
        . h($action[1])
        . '</p>

        <a
            class="btn"
            href="'
            . h($page)
            . '.php"
        >
            '
            . h($action[2])
            . '
        </a>

    </article>
    ';
}

echo '
</section>
';


/*
 * GOAL SNAPSHOT
 */
echo '
<h2>
    Your Goals
</h2>
';

if (!$goals) {

    echo '
    <section class="database-panel">

        <h3>
            Start with one goal
        </h3>

        <p>
            You have not created a recovery
            goal yet. Goals can help turn
            progress into smaller,
            measurable steps.
        </p>

        <a
            class="btn"
            href="goals.php"
        >
            Create a Goal
        </a>

    </section>
    ';

} else {

    echo '
    <section class="database-grid">
    ';

    foreach (
        $goals as $goal
    ) {

        $target =
            max(
                1,
                (int) $goal['target_amount']
            );

        $completed =
            (int) $goal['completed_amount'];

        $percent =
            min(
                100,
                (int) floor(
                    (
                        $completed /
                        $target
                    ) * 100
                )
            );

        if (
            $goal['completed_at']
        ) {

            $status = 'Completed';

        } elseif (
            $goal['target_date'] &&
            $goal['target_date'] <
            date('Y-m-d')
        ) {

            $status =
                'Past Target Date';

        } else {

            $status =
                'In Progress';
        }

        echo '
        <article class="database-panel">

            <p>
                <strong>'
                . h($status)
                . '</strong>
            </p>

            <h3>'
            . h($goal['title'])
            . '</h3>

            <p>
                '
                . h($completed)
                . ' / '
                . h($goal['target_amount'])
                . ' '
                . h($goal['unit'])
                . '
            </p>

            <progress
                max="100"
                value="'
                . h($percent)
                . '"
            >
                '
                . h($percent)
                . '%
            </progress>

            <p>
                '
                . h($percent)
                . '% complete
            </p>
        ';

        if ($goal['target_date']) {

            echo '
            <p>
                Target date:
                '
                . h($goal['target_date'])
                . '
            </p>
            ';
        }

        echo '
            <a
                href="progress.php?goal='
                . h($goal['goal_id'])
                . '"
            >
                Log Progress
            </a>

        </article>
        ';
    }

    echo '
    </section>

    <p>
        <a href="goals.php">
            View all goals
        </a>
    </p>
    ';
}


/*
 * RECENT CHECK-INS
 */
echo '
<h2>
    Recent Check-Ins
</h2>
';

if (!$checkins) {

    echo '
    <section class="database-panel">

        <p>
            You have not completed a
            check-in yet.
        </p>

        <a
            class="btn"
            href="checkin.php"
        >
            Complete Your First Check-In
        </a>

    </section>
    ';

} else {

    echo '
    <div class="database-table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Date</th>
                    <th>Mood</th>
                    <th>Craving</th>
                    <th>Behavior</th>
                    <th>Last Updated</th>
                </tr>

            </thead>

            <tbody>
    ';

    foreach (
        $checkins as $record
    ) {

        $behavior =
            (int) $record[
                'behavior_occurred'
            ] === 1
                ? 'Yes'
                : 'No';

        echo '
                <tr>

                    <td>'
                    . h(
                        $record[
                            'checkin_date'
                        ]
                    )
                    . '</td>

                    <td>'
                    . h(
                        $record[
                            'mood_rating'
                        ]
                    )
                    . '/5</td>

                    <td>'
                    . h(
                        $record[
                            'craving_rating'
                        ]
                    )
                    . '/5</td>

                    <td>'
                    . h($behavior)
                    . '</td>

                    <td>'
                    . h(
                        $record[
                            'updated_at'
                        ]
                    )
                    . '</td>

                </tr>
        ';
    }

    echo '
            </tbody>

        </table>

    </div>

    <p>
        <a href="history.php">
            View Full Check-In History
        </a>
    </p>
    ';
}


/*
 * RECENT TRIGGERS
 */
echo '
<h2>
    Recent Triggers
</h2>
';

if (!$triggers) {

    echo '
    <section class="database-panel">

        <p>
            No triggers have been recorded yet.
            Tracking triggers can help you
            recognize patterns over time.
        </p>

        <a
            class="btn"
            href="triggers.php"
        >
            Record a Trigger
        </a>

    </section>
    ';

} else {

    echo '
    <section class="database-grid">
    ';

    foreach (
        $triggers as $trigger
    ) {

        echo '
        <article class="database-panel">

            <p>
                '
                . h(
                    $trigger[
                        'trigger_date'
                    ]
                )
                . '
            </p>

            <h3>'
            . h(
                ucfirst(
                    $trigger[
                        'category'
                    ]
                )
            )
            . '</h3>

            <p>'
            . h(
                $trigger[
                    'description'
                ]
            )
            . '</p>

            <p>
                Craving level:
                '
                . h(
                    $trigger[
                        'craving_level'
                    ]
                )
                . '/5
            </p>

        </article>
        ';
    }

    echo '
    </section>

    <p>
        <a href="triggers.php">
            View Trigger Tracker
        </a>
    </p>
    ';
}


/*
 * SUPPORT RESOURCES
 */
echo '
<section class="database-panel">

    <h2>
        Need Support?
    </h2>

    <p>
        Browse recovery resources,
        support organizations, websites,
        and contact information.
    </p>

    <a
        class="btn"
        href="resources.php"
    >
        View Recovery Resources
    </a>

</section>
';

foot();