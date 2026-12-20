# RecoveryTrack 

RecoveryTrack is a PHP and MySQL web app for tracking daily habits during recovery. Users can record check-ins, review triggers, set goals and track progress. Administrators can manage accounts and the support directory and view daily activity totals.

This is a local portfolio demo. Use fictional accounts and entries. Recovery notes are stored as plain text in MySQL. The app has not been reviewed for use with real health information.

## Run it locally

Use PHP 8.2 or newer with the MySQLi extension and a running MySQL 8 server. Run the commands below from the folder containing `setup.php`.

1. Create an empty database called `recoverytrack` with the `utf8mb4` character set. In MySQL or phpMyAdmin, create a dedicated local database user named `recoverytrack` with a unique password. Give it SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX and REFERENCES privileges on this database only.
2. Copy `includes/config.example.php` to `includes/config.php`. In the **copy**, set `$dbpass` to the database password. Adjust the other connection settings if necessary. Keep the original template unchanged.
3. Initialize the database, run the local check and start the app.

```sh
php setup.php
php tests/check.php
php -S 127.0.0.1:8000 -t public
```

Open [RecoveryTrack](http://127.0.0.1:8000/) and select **Get Started**. Register a fictional account, log in, and try a daily check-in. The Goals page can create optional practice goals for your account. No user or admin accounts are preloaded.

The setup command creates six tables and adds six public support resources. It can also update existing table structures, so use a separate demo database. The web server should serve only `public/`. Configuration, setup scripts and SQL files belong outside that folder.

## Admin demo

Register a local user first. For example, if the username is `demo_user`, run the following in a second terminal from the project folder and then sign in again.

```sh
php setup.php --admin=demo_user
```

## Environment variables

You can skip the local config copy by setting `RECOVERYTRACK_DB_PASSWORD` in the environment used by both PHP commands and the web server. The template also reads these optional values.

| Variable | Default |
| --- | --- |
| `RECOVERYTRACK_DB_HOST` | `127.0.0.1` |
| `RECOVERYTRACK_DB_PORT` | `3306` |
| `RECOVERYTRACK_DB_NAME` | `recoverytrack` |
| `RECOVERYTRACK_DB_USER` | `recoverytrack` |
| `RECOVERYTRACK_TIMEZONE` | `America/Los_Angeles` |

Keep private configuration, database exports and logs out of Git. The two SQL files in this repository contain only the schema and the public resource directory. GitHub Pages cannot run the PHP backend.
