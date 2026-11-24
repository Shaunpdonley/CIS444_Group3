CREATE TABLE IF NOT EXISTS users (
 user_id INT NOT NULL AUTO_INCREMENT,
 first_name VARCHAR(100) NOT NULL,
 last_name VARCHAR(100) NOT NULL,
 email VARCHAR(255) NOT NULL,
 username VARCHAR(100) NOT NULL,
 password VARCHAR(255) NOT NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user',
 date_created TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id), UNIQUE KEY users_username(username), UNIQUE KEY users_email(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS checkins (
 checkin_id INT NOT NULL AUTO_INCREMENT,
 user_id INT NOT NULL,
 date DATE NOT NULL,
 mood TINYINT NOT NULL,
 craving_level TINYINT NOT NULL,
 behavior_occurred ENUM('yes','no') NOT NULL,
 trigger_categories VARCHAR(255) NOT NULL DEFAULT '',
 notes TEXT NOT NULL,
 PRIMARY KEY(checkin_id), UNIQUE KEY user_checkin_date(user_id,date),
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS triggers (
 trigger_id INT NOT NULL AUTO_INCREMENT,
 user_id INT NOT NULL,
 category VARCHAR(30) NOT NULL,
 description VARCHAR(500) NOT NULL,
 craving_level TINYINT NOT NULL,
 date DATE NOT NULL,
 notes TEXT NOT NULL,
 PRIMARY KEY(trigger_id), KEY user_trigger_date(user_id,date),
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS goals (
 goal_id VARCHAR(80) NOT NULL,
 user_id INT NOT NULL,
 goal_title VARCHAR(80) NOT NULL,
 category VARCHAR(30) NOT NULL,
 target_amount INT NOT NULL,
 unit VARCHAR(30) NOT NULL,
 target_date DATE NOT NULL,
 description VARCHAR(500) NOT NULL DEFAULT '',
 created_at BIGINT NOT NULL,
 sample TINYINT NOT NULL DEFAULT 0,
 PRIMARY KEY(goal_id), KEY user_goal_date(user_id,target_date),
 FOREIGN KEY(user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS goal_progress (
 entry_id VARCHAR(80) NOT NULL,
 goal_id VARCHAR(80) NOT NULL,
 amount INT NOT NULL,
 date DATE NOT NULL,
 notes VARCHAR(500) NOT NULL DEFAULT '',
 created_at BIGINT NOT NULL,
 PRIMARY KEY(entry_id), KEY goal_entry_date(goal_id,date),
 FOREIGN KEY(goal_id) REFERENCES goals(goal_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS resources (
 resource_id INT NOT NULL AUTO_INCREMENT,
 title VARCHAR(200) NOT NULL,
 description TEXT NOT NULL,
 category VARCHAR(30) NOT NULL,
 link VARCHAR(1000) NOT NULL DEFAULT '',
 phone VARCHAR(60) NOT NULL DEFAULT '',
 PRIMARY KEY(resource_id), KEY resource_category(category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
