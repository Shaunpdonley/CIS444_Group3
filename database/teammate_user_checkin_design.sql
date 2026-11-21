-- RecoveryTrack
-- Teammate Contribution: Initial User / Check-In Database Design

CREATE TABLE users (
    user_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL,
    password VARCHAR(100) NOT NULL
);

CREATE TABLE checkins (
    checkin_id INT AUTO_INCREMENT PRIMARY KEY,
    user VARCHAR(100) NOT NULL,
    checkin_date DATE NOT NULL,
    mood INT NOT NULL,
    craving INT NOT NULL,
    behavior_occured VARCHAR(3),
    notes TEXT
);

CREATE TABLE triggers (
    trigger_id VARCHAR(10) PRIMARY KEY
);

CREATE TABLE checkin_triggers (
    checkin_id INT NOT NULL,
    trigger_id VARCHAR(10) NOT NULL,

    PRIMARY KEY (checkin_id, trigger_id),

    FOREIGN KEY (checkin_id)
        REFERENCES checkins(checkin_id)
        ON DELETE CASCADE,

    FOREIGN KEY (trigger_id)
        REFERENCES triggers(trigger_id)
        ON DELETE CASCADE
);

INSERT INTO triggers VALUES ('Person');
INSERT INTO triggers VALUES ('Place');
INSERT INTO triggers VALUES ('Thing');
INSERT INTO triggers VALUES ('Event');
INSERT INTO triggers VALUES ('Stress');
INSERT INTO triggers VALUES ('Boredom');