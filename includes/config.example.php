<?php
$dbname = "Group3";
$dbpass = "ENTER_YOUR_DATABASE_PASSWORD";
$host = "localhost";
$dbuser = "Group3";
$host = getenv("RECOVERYTRACK_DB_HOST") ?: $host;
$dbname = getenv("RECOVERYTRACK_DB_NAME") ?: $dbname;
$dbuser = getenv("RECOVERYTRACK_DB_USER") ?: $dbuser;
$dbpass = getenv("RECOVERYTRACK_DB_PASSWORD") !== false ? getenv("RECOVERYTRACK_DB_PASSWORD") : $dbpass;
$port = (int) (getenv("RECOVERYTRACK_DB_PORT") ?: 3306);
