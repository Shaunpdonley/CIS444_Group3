-- RecoveryTrack: INSERT / SELECT / UPDATE / DELETE tests, grouped by page
--
-- Run AFTER sample_data.sql, as one whole file (one "Go") so the @variables
-- carry over. Each query is the same SQL the page's PHP runs, with the
-- form values filled in (in the PHP they are prepared statements with ?).
-- Each change is followed by a SELECT so the screenshot shows it worked.
-- DELETE tests only remove rows this file inserted; the sample data stays.

USE Group3;

SELECT user_id INTO @maria FROM users WHERE username = 'mgarcia';
SELECT user_id INTO @james FROM users WHERE username = 'jlee';

-- Clean up leftovers if this file was run before
DELETE FROM users     WHERE username = 'testuser';
DELETE FROM resources WHERE title = 'Test Resource';
DELETE FROM checkins  WHERE user_id = @maria AND date = '2026-11-24';

-- =================================================================
-- register.php  (users)
-- =================================================================
-- SELECT: duplicate check before creating the account (0 rows = available)
SELECT user_id FROM users WHERE username = 'testuser' OR email = 'testuser@example.com';

-- INSERT: create the account (the PHP stores password_hash($password))
INSERT INTO users (first_name, last_name, email, username, password)
VALUES ('Test', 'User', 'testuser@example.com', 'testuser',
        '$2y$10$ACwJht5tlxMjc2nErFnYA.F22RlHajSGx3FuO3UY.0Otykeu/M90K');
SET @test_user = LAST_INSERT_ID();
SELECT user_id, first_name, last_name, email, username, role, date_created FROM users WHERE user_id = @test_user;

-- =================================================================
-- login.php  (users)
-- =================================================================
-- SELECT: get the stored hash; PHP checks it with password_verify(),
-- saves user_id in the session and redirects to the dashboard.
SELECT user_id, username, password, role FROM users WHERE username = 'mgarcia' LIMIT 2;

-- =================================================================
-- dashboard.php / progress.php summary cards  (checkins, triggers)
-- =================================================================
-- SELECT: rows used to compute check-in count, current/longest streak, average craving
SELECT date, behavior_occurred, craving_level FROM checkins WHERE user_id = @maria ORDER BY date;

-- SELECT: "Most Logged Trigger" card
SELECT category, COUNT(*) AS total FROM triggers WHERE user_id = @maria
GROUP BY category ORDER BY total DESC, category ASC LIMIT 1;

-- SELECT: "Recent Check-Ins" list
SELECT date, mood, craving_level FROM checkins WHERE user_id = @maria ORDER BY date DESC LIMIT 5;

-- =================================================================
-- checkin.php  (checkins)
-- =================================================================
-- SELECT: block a second check-in on the same date (0 rows = OK)
SELECT checkin_id FROM checkins WHERE user_id = @maria AND date = '2026-11-24' AND checkin_id <> 0;

-- INSERT: save today's check-in (checked boxes joined with commas)
INSERT INTO checkins (date, mood, craving_level, behavior_occurred, trigger_categories, notes, user_id)
VALUES ('2026-11-24', 3, 2, 'no', 'stress,boredom', 'Test check-in.', @maria);
SET @test_checkin = LAST_INSERT_ID();
SELECT * FROM checkins WHERE checkin_id = @test_checkin;

-- UPDATE: edit the check-in (checkin.php?edit=ID)
UPDATE checkins SET date = '2026-11-24', mood = 4, craving_level = 1, behavior_occurred = 'no',
       trigger_categories = 'event', notes = 'Test check-in (edited).'
WHERE checkin_id = @test_checkin AND user_id = @maria;
SELECT * FROM checkins WHERE checkin_id = @test_checkin;

-- =================================================================
-- history.php  (checkins)
-- =================================================================
-- SELECT: full history, newest first (no filters)
SELECT * FROM checkins WHERE user_id = @maria ORDER BY date DESC;

-- SELECT: search form with filters filled in
--   craving = 4, date range 11/18 - 11/24, notes keyword "work", "place" trigger
--   (should return Maria's 11/18 check-in)
SELECT * FROM checkins
WHERE user_id = @maria
  AND craving_level = 4
  AND date >= '2026-11-18' AND date <= '2026-11-24'
  AND notes LIKE '%work%'
  AND FIND_IN_SET('place', trigger_categories) > 0
ORDER BY date DESC;

-- DELETE: delete button on a history entry
DELETE FROM checkins WHERE checkin_id = @test_checkin AND user_id = @maria;
SELECT COUNT(*) AS checkin_left FROM checkins WHERE checkin_id = @test_checkin;

-- =================================================================
-- triggers.php  (triggers)
-- =================================================================
-- INSERT: Add Trigger form
INSERT INTO triggers (category, description, date, craving_level, notes, user_id)
VALUES ('emotion', 'Test trigger: frustrated in traffic', '2026-11-24', 3, '', @james);
SET @test_trigger = LAST_INSERT_ID();
SELECT * FROM triggers WHERE trigger_id = @test_trigger;

-- SELECT: search by keyword + category, newest first
SELECT * FROM triggers
WHERE user_id = @james
  AND (description LIKE '%traffic%' OR notes LIKE '%traffic%')
  AND category = 'emotion'
ORDER BY date DESC, trigger_id DESC;

-- UPDATE: edit trigger
UPDATE triggers SET category = 'emotion', description = 'Test trigger: frustrated in traffic',
       date = '2026-11-24', craving_level = 2, notes = 'Put on a podcast.'
WHERE trigger_id = @test_trigger AND user_id = @james;
SELECT * FROM triggers WHERE trigger_id = @test_trigger;

-- DELETE: delete trigger
DELETE FROM triggers WHERE trigger_id = @test_trigger AND user_id = @james;
SELECT COUNT(*) AS trigger_left FROM triggers WHERE trigger_id = @test_trigger;

-- =================================================================
-- goals.html -> goals-data.php  (goals)
-- =================================================================
SET @test_goal = REPLACE(UUID(), '-', '');
SET @now_ms    = CAST(UNIX_TIMESTAMP(NOW(3)) * 1000 AS UNSIGNED);

-- INSERT: new goal
INSERT INTO goals (goal_title, category, target_amount, unit, target_date, description, goal_id, user_id, created_at)
VALUES ('Test goal: journal entries', 'Personal', 10, 'entries', '2026-12-20', '', @test_goal, @maria, @now_ms);
SELECT * FROM goals WHERE goal_id = @test_goal;

-- SELECT: load the user's goals (page then computes percent and status)
SELECT * FROM goals WHERE user_id = @maria ORDER BY created_at, goal_id;

-- UPDATE: edit goal
UPDATE goals SET goal_title = 'Test goal: journal entries', category = 'Personal', target_amount = 15,
       unit = 'entries', target_date = '2026-12-31', description = 'Raised the target.'
WHERE goal_id = @test_goal AND user_id = @maria;
SELECT * FROM goals WHERE goal_id = @test_goal;

-- =================================================================
-- progress.html -> goals-data.php  (goal_progress)
-- =================================================================
SET @test_entry = REPLACE(UUID(), '-', '');

-- INSERT: log progress toward the goal
INSERT INTO goal_progress (entry_id, goal_id, amount, date, notes, created_at)
VALUES (@test_entry, @test_goal, 3, '2026-11-24', 'Test entry.', @now_ms + 1);

-- SELECT: load all progress entries for the user's goals
SELECT p.* FROM goal_progress p JOIN goals g ON g.goal_id = p.goal_id
WHERE g.user_id = @maria ORDER BY p.created_at, p.entry_id;

-- UPDATE: edit the entry
UPDATE goal_progress SET amount = 4, date = '2026-11-24', notes = 'Test entry (edited).'
WHERE entry_id = @test_entry;
SELECT * FROM goal_progress WHERE entry_id = @test_entry;

-- DELETE: delete the entry
DELETE FROM goal_progress WHERE entry_id = @test_entry;
SELECT COUNT(*) AS entry_left FROM goal_progress WHERE entry_id = @test_entry;

-- DELETE: delete the goal; any progress left on it is removed by ON DELETE CASCADE
INSERT INTO goal_progress (entry_id, goal_id, amount, date, notes, created_at)
VALUES (REPLACE(UUID(), '-', ''), @test_goal, 1, '2026-11-24', '', @now_ms + 2);
DELETE FROM goals WHERE goal_id = @test_goal AND user_id = @maria;
SELECT COUNT(*) AS goal_left     FROM goals         WHERE goal_id = @test_goal;
SELECT COUNT(*) AS progress_left FROM goal_progress WHERE goal_id = @test_goal;

-- =================================================================
-- resources.php  (resources, read-only for users)
-- =================================================================
-- SELECT: keyword + category search, sorted by title
SELECT * FROM resources
WHERE (title LIKE '%line%' OR description LIKE '%line%')
  AND category = 'crisis'
ORDER BY title ASC;

-- =================================================================
-- admin.php  (users, resources, totals)  - admin role only
-- =================================================================
-- SELECT: Total Users / Total Logs / Total Resources cards
SELECT COUNT(*) AS total FROM users;
SELECT COUNT(*) AS total FROM checkins;
SELECT COUNT(*) AS total FROM resources;

-- SELECT: Manage Users search (keyword + role)
SELECT user_id, first_name, last_name, email, username, role, date_created FROM users
WHERE (first_name LIKE '%test%' OR last_name LIKE '%test%' OR username LIKE '%test%' OR email LIKE '%test%')
  AND role = 'user'
ORDER BY username;

-- UPDATE: admin edits a user (and can change role)
UPDATE users SET first_name = 'Test', last_name = 'Account', email = 'test.account@example.com',
       username = 'testuser', role = 'admin'
WHERE user_id = @test_user;
SELECT user_id, first_name, last_name, email, username, role FROM users WHERE user_id = @test_user;

-- INSERT: Add Resource
INSERT INTO resources (title, description, category, link, phone)
VALUES ('Test Resource', 'Placeholder added by CRUD test.', 'general', 'https://example.com', '');
SET @test_resource = LAST_INSERT_ID();
SELECT * FROM resources WHERE resource_id = @test_resource;

-- UPDATE: edit resource
UPDATE resources SET title = 'Test Resource', description = 'Placeholder (edited).', category = 'general',
       link = 'https://example.com', phone = '555-0100'
WHERE resource_id = @test_resource;
SELECT * FROM resources WHERE resource_id = @test_resource;

-- DELETE: delete resource
DELETE FROM resources WHERE resource_id = @test_resource;
SELECT COUNT(*) AS resource_left FROM resources WHERE resource_id = @test_resource;

-- DELETE: admin deletes a user; their records in every table cascade
INSERT INTO triggers (category, description, date, craving_level, notes, user_id)
VALUES ('other', 'Cascade check', '2026-11-24', 1, '', @test_user);
DELETE FROM users WHERE user_id = @test_user;
SELECT COUNT(*) AS user_left     FROM users    WHERE user_id = @test_user;
SELECT COUNT(*) AS triggers_left FROM triggers WHERE user_id = @test_user;
