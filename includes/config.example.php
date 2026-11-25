<?php

/**
 * RecoveryTrack database configuration.
 *
 * The defaults below match the CSUSM class database.
 */

$host = getenv('RECOVERYTRACK_DB_HOST')
    ?: 'localhost';

$dbname = getenv('RECOVERYTRACK_DB_NAME')
    ?: 'mitch225';

$dbuser = getenv('RECOVERYTRACK_DB_USER')
    ?: 'mitch225';

$dbpassEnv = getenv('RECOVERYTRACK_DB_PASSWORD');

$dbpass = $dbpassEnv !== false
    ? $dbpassEnv
    : 'ENTER_YOUR_DATABASE_PASSWORD';

$port = (int) (
    getenv('RECOVERYTRACK_DB_PORT')
    ?: 3306
);