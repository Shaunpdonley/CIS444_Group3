<?php

/**
 * RecoveryTrack database configuration.
 *
 * The defaults below match the CSUSM Group 3 database.
 */

$host = getenv('RECOVERYTRACK_DB_HOST')
    ?: 'localhost';

$dbname = getenv('RECOVERYTRACK_DB_NAME')
    ?: 'Group3';

$dbuser = getenv('RECOVERYTRACK_DB_USER')
    ?: 'Group3';

$dbpassEnv = getenv('RECOVERYTRACK_DB_PASSWORD');

$dbpass = $dbpassEnv !== false
    ? $dbpassEnv
    : 'ENTER_YOUR_DATABASE_PASSWORD';

$port = (int) (
    getenv('RECOVERYTRACK_DB_PORT')
    ?: 3306
);