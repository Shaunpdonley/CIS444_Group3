<?php
function db()
{
    static $conn;
    if ($conn) return $conn;
    // A private local config is optional when environment variables are set.
    $config = __DIR__ . '/config.php';
    require (is_file($config) ? $config : __DIR__ . '/config.example.php');
    if (!isset($dbpass) || $dbpass === '' || $dbpass === false) {
        throw new RuntimeException('Set RECOVERYTRACK_DB_PASSWORD or configure includes/config.php.');
    }
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('Enable the PHP mysqli extension.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli($host, $dbuser, $dbpass, $dbname, $port);
    $conn->set_charset('utf8mb4');
    return $conn;
}

function sql($query, $params = [])
{
    $stmt = db()->prepare($query);
    if ($params) $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt;
}

function rows($query, $params = [])
{
    $stmt = sql($query, $params);
    $meta = $stmt->result_metadata();
    $values = [];
    $refs = [];
    foreach ($meta->fetch_fields() as $field) {
        $values[$field->name] = null;
        $refs[] = &$values[$field->name];
    }
    $stmt->bind_result(...$refs);
    $result = [];
    while ($stmt->fetch()) {
        $row = [];
        foreach ($values as $key => $value) $row[$key] = $value;
        $result[] = $row;
    }
    $stmt->close();
    return $result;
}

function one($query, $params = [])
{
    $result = rows($query, $params);
    return $result[0] ?? null;
}
