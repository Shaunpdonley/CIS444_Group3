<?php
require __DIR__ . '/includes/common.php';
require __DIR__ . '/includes/summary.php';

$current = user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="stylesheet" href="database.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta
        name="description"
        content="Record goal updates and review your progress with RecoveryTrack."
    >
    <title>Progress | RecoveryTrack</title>

    <link rel="stylesheet" href="goals-progress.css">
    <script src="goals-progress.js" defer></script>
</head>

<body>

    <a class="skip-link" href="#main">
        Skip to content
    </a>

    <nav class="navbar" aria-label="Main navigation">

        <a href="dashboard.php" class="logo">
            RecoveryTrack
        </a>

        <ul class="nav-links">
            <li>
                <a href="dashboard.php">
                    Dashboard
                </a>
            </li>

            <li>
                <a href="checkin.php">
                    Check-In
                </a>
            </li>

            <li>
                <a href="history.php">
                    History
                </a>
            </li>

            <li>
                <a href="goals.php">
                    Goals
                </a>
            </li>

            <li>
                <a href="triggers.php">
                    Triggers
                </a>
            </li>

            <li>
                <a
                    href="progress.php"
                    aria-current="page"
                >
                    Progress
                </a>
            </li>

            <li>
                <a href="resources.php">
                    Resources
                </a>
            </li>

            <li>
                <a href="logout.php">
                    Logout
                </a>
            </li>
        </ul>

    </nav>

    <main
        id="main"
        class="page-container"
    >

        <header class="page-header">

            <div>

                <p class="eyebrow">
                    KEEP MOVING FORWARD
                </p>

                <h1>
                    My Progress
                </h1>

                <p>
                    A place to record your steps
                    and see how far you have come.
                </p>

            </div>

            <a
                class="secondary-btn"
                href="goals.php"
            >
                Manage Goals
                <span aria-hidden="true">
                    &rarr;
                </span>
            </a>

        </header>

        <p class="demo-note">
            Your goals and progress updates are saved
            to your RecoveryTrack account.
        </p>

        <p
            id="storageMessage"
            class="notice error-message"
            role="alert"
            hidden
        ></p>

        <noscript>
            <p class="notice error-message">
                Turn on JavaScript to record updates
                and view progress. You can still use
                the navigation links.
            </p>
        </noscript>

        <p
            id="pageMessage"
            class="page-message"
            role="status"
            aria-live="polite"
        ></p>

        <?php
        summary_cards(
            recovery_summary(
                $current['user_id']
            )
        );
        ?>

        <p>
            Streaks count consecutive check-ins
            marked No for the behavior. Missing days
            break a recorded streak.
        </p>

        <section
            class="summary-grid"
            aria-label="Goal summary"
        >

            <div class="summary-card panel">
                <p>In Progress</p>

                <strong id="activeGoals">
                    0
                </strong>

                <span>
                    Goals you are working on
                </span>
            </div>

            <div class="summary-card panel">
                <p>Completed</p>

                <strong id="completedGoals">
                    0
                </strong>

                <span>
                    Goals that reached their target
                </span>
            </div>

            <div class="summary-card panel">
                <p>Past Target Date</p>

                <strong id="overdueGoals">
                    0
                </strong>

                <span>
                    Unfinished goals to review
                </span>
            </div>

            <div class="summary-card panel">
                <p>Average Completion</p>

                <strong id="averageProgress">
                    0%
                </strong>

                <span>
                    Average across all saved goals
                </span>
            </div>

        </section>

        <div class="page-layout progress-layout">

            <section
                class="panel form-panel"
                aria-labelledby="entryFormTitle"
            >

                <div class="section-heading">

                    <h2 id="entryFormTitle">
                        Log Progress
                    </h2>

                    <p>
                        Add the amount you completed
                        this time.
                    </p>

                </div>

                <p
                    id="noGoalsNote"
                    class="field-help"
                >
                    Add a goal on the
                    <a href="goals.php">
                        Goals page
                    </a>
                    before recording progress.
                </p>

                <form id="entryForm">

                    <input
                        type="hidden"
                        id="entryId"
                        name="entry_id"
                    >

                    <fieldset
                        id="entryFields"
                        class="plain-fieldset"
                        disabled
                    >

                        <legend class="visually-hidden">
                            Progress update details
                        </legend>

                        <div class="form-group">

                            <label for="entryGoal">
                                Goal
                            </label>

                            <select
                                id="entryGoal"
                                name="goal_id"
                                required
                            >
                                <option value="">
                                    Choose a goal
                                </option>
                            </select>

                        </div>

                        <div class="form-group">

                            <label for="entryAmount">
                                Amount completed this time
                            </label>

                            <input
                                type="number"
                                id="entryAmount"
                                name="amount"
                                min="1"
                                max="10000"
                                step="1"
                                aria-describedby="entryUnitHelp"
                                placeholder="1"
                                required
                            >

                            <p
                                id="entryUnitHelp"
                                class="field-help"
                            >
                                Choose a goal to see its unit.
                            </p>

                        </div>

                        <div class="form-group">

                            <label for="entryDate">
                                Date completed
                            </label>

                            <input
                                type="date"
                                id="entryDate"
                                name="entry_date"
                                min="1900-01-01"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="entryNotes">
                                Notes
                                <span class="optional">
                                    (optional)
                                </span>
                            </label>

                            <textarea
                                id="entryNotes"
                                name="notes"
                                rows="3"
                                maxlength="500"
                                placeholder="What went well today?"
                            ></textarea>

                        </div>

                        <p
                            id="entryFormMessage"
                            class="error-message"
                            role="alert"
                        ></p>

                        <div class="button-row">

                            <button
                                type="submit"
                                id="saveEntryButton"
                                class="btn"
                            >
                                Save Progress
                            </button>

                            <button
                                type="button"
                                id="cancelEntryEdit"
                                class="secondary-btn"
                                hidden
                            >
                                Cancel Edit
                            </button>

                        </div>

                    </fieldset>

                </form>

                <p class="section-note">
                    These totals come from your saved
                    goal updates. Check-in and trigger
                    summaries appear above.
                </p>

            </section>

            <div class="progress-content">

                <section
                    aria-labelledby="goalProgressTitle"
                >

                    <div class="list-heading">

                        <h2 id="goalProgressTitle">
                            Goal Overview
                        </h2>

                        <a
                            class="text-link"
                            href="goals.php"
                        >
                            View Goals
                        </a>

                    </div>

                    <div
                        id="progressList"
                        class="card-list"
                    ></div>

                    <div
                        id="progressEmpty"
                        class="empty-state panel"
                    >

                        <h3>
                            Your progress starts here
                        </h3>

                        <p>
                            Create a goal, then come
                            back to record your first step.
                        </p>

                        <a
                            class="btn"
                            href="goals.php"
                        >
                            Add a Goal
                        </a>

                    </div>

                </section>

                <section
                    class="updates-section"
                    aria-labelledby="updatesTitle"
                >

                    <div class="list-heading">

                        <div>

                            <h2 id="updatesTitle">
                                Progress History
                            </h2>

                            <p
                                id="entryCount"
                                class="muted"
                                aria-live="polite"
                            >
                                0 updates
                            </p>

                        </div>

                    </div>

                    <div class="filters panel">

                        <div
                            class="form-group search-field"
                        >

                            <label for="historyGoal">
                                Filter by goal
                            </label>

                            <select id="historyGoal">
                                <option value="all">
                                    All goals
                                </option>
                            </select>

                        </div>

                        <div class="form-group">

                            <label for="historySort">
                                Sort by
                            </label>

                            <select id="historySort">

                                <option value="newest">
                                    Newest date first
                                </option>

                                <option value="oldest">
                                    Oldest date first
                                </option>

                            </select>

                        </div>

                    </div>

                    <div
                        id="entryList"
                        class="card-list"
                    ></div>

                    <p
                        id="historyEmpty"
                        class="empty-state panel"
                    >
                        No updates yet. Use the form
                        to record your progress.
                    </p>

                </section>

            </div>

        </div>

    </main>

    <template id="goalCardTemplate">

        <article class="goal-card panel">

            <div class="card-top">

                <span class="category-label"></span>

                <span class="status-badge"></span>

            </div>

            <h3 class="goal-title"></h3>

            <div class="progress-label">

                <span class="goal-amount"></span>

                <strong class="goal-percent"></strong>

            </div>

            <progress
                max="100"
                value="0"
            ></progress>

            <div class="card-bottom">

                <p class="goal-due muted"></p>

                <span
                    class="sample-label"
                    hidden
                >
                    Sample goal
                </span>

            </div>

            <button
                type="button"
                class="small-btn choose-goal"
            >
                Log an Update
            </button>

        </article>

    </template>

    <template id="entryCardTemplate">

        <article class="entry-card panel">

            <div class="card-top">

                <h3 class="entry-title"></h3>

                <time
                    class="entry-date muted"
                ></time>

            </div>

            <p class="entry-amount"></p>

            <p class="entry-notes muted"></p>

            <div class="button-row">

                <button
                    type="button"
                    class="small-btn edit-entry"
                >
                    Edit
                </button>

                <button
                    type="button"
                    class="small-btn danger-btn delete-entry"
                >
                    Delete
                </button>

            </div>

        </article>

    </template>

    <footer>
        <p>
            &copy; 2026 RecoveryTrack
            &middot; Small steps, steady progress.
        </p>
    </footer>

</body>
</html>