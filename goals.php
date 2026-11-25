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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Create and manage your personal recovery goals with RecoveryTrack."
    >

    <title>Goals | RecoveryTrack</title>

    <link
        rel="stylesheet"
        href="goals-progress.css"
    >

    <script
        src="goals-progress.js"
        defer
    ></script>
</head>

<body>

    <a
        class="skip-link"
        href="#main"
    >
        Skip to content
    </a>

    <nav
        class="navbar"
        aria-label="Main navigation"
    >

        <a
            href="dashboard.php"
            class="logo"
        >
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
                <a
                    href="goals.php"
                    aria-current="page"
                >
                    Goals
                </a>
            </li>

            <li>
                <a href="triggers.php">
                    Triggers
                </a>
            </li>

            <li>
                <a href="progress.php">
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
                    ONE STEP AT A TIME
                </p>

                <h1>
                    My Goals
                </h1>

                <p>
                    Set small goals and build on the
                    progress you make.
                </p>

            </div>

            <a
                class="secondary-btn"
                href="progress.php"
            >
                View Progress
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
                Turn on JavaScript to add goals and
                view progress. You can still use the
                navigation links.
            </p>
        </noscript>

        <p
            id="pageMessage"
            class="page-message"
            role="status"
            aria-live="polite"
        ></p>

        <div class="page-layout">

            <section
                class="panel form-panel"
                aria-labelledby="goalFormTitle"
            >

                <div class="section-heading">

                    <h2 id="goalFormTitle">
                        Add a Goal
                    </h2>

                    <p>
                        Choose something you can measure.
                    </p>

                </div>

                <form id="goalForm">

                    <input
                        type="hidden"
                        id="goalId"
                        name="goal_id"
                    >

                    <div class="form-group">

                        <label for="goalTitle">
                            Goal name
                        </label>

                        <input
                            type="text"
                            id="goalTitle"
                            name="title"
                            maxlength="80"
                            placeholder="Example: Go for a walk"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="goalCategory">
                            Category
                        </label>

                        <select
                            id="goalCategory"
                            name="category"
                            required
                        >

                            <option value="">
                                Choose a category
                            </option>

                            <option value="Wellness">
                                Wellness
                            </option>

                            <option value="Support">
                                Support
                            </option>

                            <option value="Healthy habits">
                                Healthy habits
                            </option>

                            <option value="Personal">
                                Personal
                            </option>

                        </select>

                    </div>

                    <div class="form-row">

                        <div class="form-group">

                            <label for="goalTarget">
                                Target amount
                            </label>

                            <input
                                type="number"
                                id="goalTarget"
                                name="target_amount"
                                min="1"
                                max="10000"
                                step="1"
                                placeholder="5"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label for="goalUnit">
                                Unit
                            </label>

                            <input
                                type="text"
                                id="goalUnit"
                                name="unit"
                                maxlength="30"
                                placeholder="walks"
                                required
                            >

                        </div>

                    </div>

                    <p class="field-help">
                        For example: 5 walks,
                        3 meetings, or 7 journal entries.
                    </p>

                    <div class="form-group">

                        <label for="goalDueDate">
                            Target date
                        </label>

                        <input
                            type="date"
                            id="goalDueDate"
                            name="due_date"
                            min="1900-01-01"
                            max="9999-12-31"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="goalNotes">
                            Notes
                            <span class="optional">
                                (optional)
                            </span>
                        </label>

                        <textarea
                            id="goalNotes"
                            name="notes"
                            rows="3"
                            maxlength="500"
                            placeholder="What will help you reach this goal?"
                        ></textarea>

                    </div>

                    <p
                        id="goalFormMessage"
                        class="error-message"
                        role="alert"
                    ></p>

                    <div class="button-row">

                        <button
                            type="submit"
                            id="saveGoalButton"
                            class="btn"
                        >
                            Add Goal
                        </button>

                        <button
                            type="button"
                            id="cancelGoalEdit"
                            class="secondary-btn"
                            hidden
                        >
                            Cancel Edit
                        </button>

                    </div>

                </form>

            </section>

            <section
                class="goals-section"
                aria-labelledby="savedGoalsTitle"
            >

                <div class="list-heading">

                    <div>

                        <h2 id="savedGoalsTitle">
                            Your Goals
                        </h2>

                        <p
                            id="goalCount"
                            class="muted"
                            aria-live="polite"
                        >
                            0 goals
                        </p>

                    </div>

                    <span class="small-label">
                        Every step counts
                    </span>

                </div>

                <div class="filters panel">

                    <div
                        class="form-group search-field"
                    >

                        <label for="goalSearch">
                            Search goals
                        </label>

                        <input
                            type="search"
                            id="goalSearch"
                            placeholder="Search by name or notes"
                        >

                    </div>

                    <div class="form-group">

                        <label for="goalFilter">
                            Status
                        </label>

                        <select id="goalFilter">

                            <option value="all">
                                All goals
                            </option>

                            <option value="active">
                                In progress
                            </option>

                            <option value="completed">
                                Completed
                            </option>

                            <option value="overdue">
                                Past target date
                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="goalSort">
                            Sort by
                        </label>

                        <select id="goalSort">

                            <option value="due">
                                Target date
                            </option>

                            <option value="newest">
                                Newest first
                            </option>

                            <option value="title">
                                Name A–Z
                            </option>

                            <option value="progress">
                                Most progress
                            </option>

                        </select>

                    </div>

                </div>

                <div
                    id="goalList"
                    class="card-list"
                ></div>

                <div
                    id="goalsEmpty"
                    class="empty-state panel"
                >

                    <span
                        class="empty-symbol"
                        aria-hidden="true"
                    >
                        +
                    </span>

                    <h3 id="goalsEmptyTitle">
                        Start with one small goal
                    </h3>

                    <p id="goalsEmptyText">
                        Use the form to add a goal,
                        or try a few labeled sample
                        goals to see how these pages work.
                    </p>

                    <button
                        type="button"
                        id="loadSamples"
                        class="secondary-btn"
                    >
                        Try Sample Goals
                    </button>

                </div>

            </section>

        </div>

    </main>

    <template id="goalCardTemplate">

        <article class="goal-card panel">

            <div class="card-top">

                <span class="category-label"></span>

                <span class="status-badge"></span>

            </div>

            <h3 class="goal-title"></h3>

            <p class="goal-notes muted"></p>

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

            <div class="card-actions">

                <a
                    class="text-link log-link"
                    href="progress.php"
                >
                    Log Progress
                    <span aria-hidden="true">
                        &rarr;
                    </span>
                </a>

                <div class="button-row">

                    <button
                        type="button"
                        class="small-btn edit-goal"
                    >
                        Edit
                    </button>

                    <button
                        type="button"
                        class="small-btn danger-btn delete-goal"
                    >
                        Delete
                    </button>

                </div>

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