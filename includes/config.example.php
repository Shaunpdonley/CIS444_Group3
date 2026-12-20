<?php
// Use environment variables or copy this file to config.php for local settings.
// Keep passwords in your environment or the ignored copy, never in this template.
$host = getenv('RECOVERYTRACK_DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('RECOVERYTRACK_DB_PORT') ?: 3306);
$dbname = getenv('RECOVERYTRACK_DB_NAME') ?: 'recoverytrack';
$dbuser = getenv('RECOVERYTRACK_DB_USER') ?: 'recoverytrack';
$dbpass = getenv('RECOVERYTRACK_DB_PASSWORD');
