-- RecoveryTrack: sample data  (matches database.sql in the project root)
--
-- HOW TO RUN (phpMyAdmin SQL tab or the mysql command line):
--   1. Make sure the tables exist:  SHOW TABLES;
--      You should see: checkins, goal_progress, goals, resources, triggers, users.
--      If not, run ../database.sql first.
--   2. Run this whole file at once (one "Go"), so the @variables carry over.
--   3. Screenshot each SELECT * result at the bottom.
--
-- Safe to re-run: step 0 deletes only these sample users (and, through
-- ON DELETE CASCADE, their check-ins, triggers, goals and progress).
--
-- Sample logins (bcrypt hashes; login.php's password_verify() accepts them):
--   mgarcia / RecoverMe1!     jlee / RecoverMe1!     tnguyen / RecoverMe1!
--   rt_admin / Admin444!      (role = admin, can open admin.php)

USE Group3;

-- 0. Remove earlier copies of the sample users so this file can be re-run
DELETE FROM users WHERE username IN ('mgarcia', 'jlee', 'tnguyen', 'rt_admin');

-- ---------------------------------------------------------------
-- users  (register.php)
-- ---------------------------------------------------------------
INSERT INTO users (first_name, last_name, email, username, password, role)
VALUES ('Maria', 'Garcia', 'mgarcia@example.com', 'mgarcia',
        '$2y$10$ACwJht5tlxMjc2nErFnYA.F22RlHajSGx3FuO3UY.0Otykeu/M90K', 'user');
SET @maria = LAST_INSERT_ID();

INSERT INTO users (first_name, last_name, email, username, password, role)
VALUES ('James', 'Lee', 'jlee@example.com', 'jlee',
        '$2y$10$ACwJht5tlxMjc2nErFnYA.F22RlHajSGx3FuO3UY.0Otykeu/M90K', 'user');
SET @james = LAST_INSERT_ID();

INSERT INTO users (first_name, last_name, email, username, password, role)
VALUES ('Tina', 'Nguyen', 'tnguyen@example.com', 'tnguyen',
        '$2y$10$ACwJht5tlxMjc2nErFnYA.F22RlHajSGx3FuO3UY.0Otykeu/M90K', 'user');
SET @tina = LAST_INSERT_ID();

INSERT INTO users (first_name, last_name, email, username, password, role)
VALUES ('Site', 'Admin', 'rt_admin@example.com', 'rt_admin',
        '$2y$10$VeQth9BAiOyTw8qslo228e6sKmxaK4TRW/PJbOVULuW9dwhhQxlMe', 'admin');

-- ---------------------------------------------------------------
-- checkins  (checkin.php)
-- trigger_categories holds the checked boxes as a comma list, e.g. 'stress,place'.
-- One check-in per user per date (UNIQUE user_id + date).
-- ---------------------------------------------------------------
INSERT INTO checkins (user_id, date, mood, craving_level, behavior_occurred, trigger_categories, notes) VALUES
    (@maria, '2026-11-18', 2, 4, 'no',  'stress,place',  'Rough day at work, went for a walk instead.'),
    (@maria, '2026-11-19', 3, 3, 'no',  'boredom',       'Called my sponsor in the evening.'),
    (@maria, '2026-11-20', 4, 2, 'no',  '',              'Good sleep, felt steady.'),
    (@maria, '2026-11-21', 2, 5, 'yes', 'person,event',  'Friend''s party. Slipped, back on track tomorrow.'),
    (@maria, '2026-11-22', 3, 3, 'no',  'stress',        'Back on track.'),
    (@maria, '2026-11-23', 4, 2, 'no',  '',              'Went to a meeting.'),
    (@james, '2026-11-20', 3, 3, 'no',  'thing',         'First week without cigarettes.'),
    (@james, '2026-11-22', 4, 2, 'no',  '',              'Gym helped a lot.'),
    (@tina,  '2026-11-23', 5, 1, 'no',  '',              'Thirty days today!');

-- ---------------------------------------------------------------
-- triggers  (triggers.php)
-- ---------------------------------------------------------------
INSERT INTO triggers (user_id, category, description, craving_level, date, notes) VALUES
    (@maria, 'place',   'Drove past my old bar',            4, '2026-11-18', 'Taking a different route home now.'),
    (@maria, 'emotion', 'Anxious after a work deadline',    3, '2026-11-19', ''),
    (@maria, 'person',  'Ran into an old drinking buddy',   5, '2026-11-21', 'Leave early if he is there.'),
    (@maria, 'place',   'Grocery store wine aisle',         3, '2026-11-22', 'Use self-checkout, skip that aisle.'),
    (@james, 'thing',   'Smelled smoke outside the office', 3, '2026-11-20', 'Chewed gum.'),
    (@tina,  'event',   'Family holiday dinner planning',   2, '2026-11-23', '');

-- ---------------------------------------------------------------
-- goals  (goals.html -> goals-data.php)
-- goal_id is a 32-character hex string and created_at is milliseconds,
-- the same formats goals-data.php generates.
-- ---------------------------------------------------------------
SET @g_meet  = REPLACE(UUID(), '-', '');
SET @g_walk  = REPLACE(UUID(), '-', '');
SET @g_smoke = REPLACE(UUID(), '-', '');
SET @g_books = REPLACE(UUID(), '-', '');
SET @now_ms  = CAST(UNIX_TIMESTAMP(NOW(3)) * 1000 AS UNSIGNED);

INSERT INTO goals (goal_id, user_id, goal_title, category, target_amount, unit, target_date, description, created_at) VALUES
    (@g_meet,  @maria, 'Attend support meetings', 'Support',        8,  'meetings', '2026-12-31', 'Two meetings a week through December.', @now_ms),
    (@g_walk,  @maria, 'Walk every day',          'Healthy habits', 30, 'days',     '2026-12-15', '',                                       @now_ms + 1),
    (@g_smoke, @james, 'Smoke-free days',         'Wellness',       60, 'days',     '2027-01-20', 'Use the patch for the first month.',    @now_ms + 2),
    (@g_books, @tina,  'Read recovery books',     'Personal',       3,  'books',    '2026-12-20', '',                                       @now_ms + 3);

-- ---------------------------------------------------------------
-- goal_progress  (progress.html -> goals-data.php)
-- ---------------------------------------------------------------
INSERT INTO goal_progress (entry_id, goal_id, amount, date, notes, created_at) VALUES
    (REPLACE(UUID(), '-', ''), @g_meet,  2,  '2026-11-16', 'Tuesday and Thursday meetings.', @now_ms + 10),
    (REPLACE(UUID(), '-', ''), @g_meet,  2,  '2026-11-23', '',                               @now_ms + 11),
    (REPLACE(UUID(), '-', ''), @g_walk,  7,  '2026-11-22', 'One full week.',                 @now_ms + 12),
    (REPLACE(UUID(), '-', ''), @g_smoke, 10, '2026-11-22', 'Ten days in.',                   @now_ms + 13),
    (REPLACE(UUID(), '-', ''), @g_books, 1,  '2026-11-19', 'Finished the first one.',        @now_ms + 14);

-- ---------------------------------------------------------------
-- resources  (admin.php adds them, resources.php lists them)
-- Same rows as ../resources_seed.sql; skipped if they already exist.
-- ---------------------------------------------------------------
INSERT INTO resources (title, description, category, link, phone)
SELECT '988 Suicide & Crisis Lifeline', 'Free, confidential support 24/7 for anyone in emotional distress or crisis.', 'crisis', 'https://988lifeline.org', '988'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = '988 Suicide & Crisis Lifeline');

INSERT INTO resources (title, description, category, link, phone)
SELECT 'SAMHSA National Helpline', 'Free, confidential treatment referral and information line, 24/7.', 'general', 'https://www.samhsa.gov/find-help/national-helpline', '1-800-662-4357'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'SAMHSA National Helpline');

INSERT INTO resources (title, description, category, link, phone)
SELECT 'Alcoholics Anonymous', 'Peer support meetings for people who want to stop drinking.', 'alcohol', 'https://www.aa.org', ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Alcoholics Anonymous');

INSERT INTO resources (title, description, category, link, phone)
SELECT 'Narcotics Anonymous', 'Peer support meetings for people recovering from drug addiction.', 'drugs', 'https://na.org', ''
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Narcotics Anonymous');

INSERT INTO resources (title, description, category, link, phone)
SELECT 'Smokefree.gov', 'Tools, apps, and coaching to help you quit smoking or vaping.', 'smoking', 'https://smokefree.gov', '1-800-QUIT-NOW'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'Smokefree.gov');

INSERT INTO resources (title, description, category, link, phone)
SELECT 'National Problem Gambling Helpline', 'Confidential 24/7 help for gambling problems.', 'gambling', 'https://www.ncpgambling.org', '1-800-GAMBLER'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM resources WHERE title = 'National Problem Gambling Helpline');

-- ---------------------------------------------------------------
-- Table contents after loading (SCREENSHOT EACH RESULT)
-- ---------------------------------------------------------------
SELECT user_id, first_name, last_name, email, username, LEFT(password, 20) AS password_hash_start, role, date_created FROM users;
SELECT * FROM checkins;
SELECT * FROM triggers;
SELECT * FROM goals;
SELECT * FROM goal_progress;
SELECT * FROM resources;
