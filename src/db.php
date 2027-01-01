<?php
/** Data layer: connect to MySQL, create the tables and the staff account. */
function env(string $key, string $default): string { $v = getenv($key); return $v === false ? $default : $v; }

function connect(): PDO {
    $dsn = 'mysql:host=' . env('DB_HOST', '127.0.0.1') . ';dbname=' . env('DB_NAME', 'campus360') . ';charset=utf8mb4';
    return new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
}

/** Run a prepared statement (prevents SQL injection). */
function q(PDO $db, string $sql, array $args = []): PDOStatement { $s = $db->prepare($sql); $s->execute($args); return $s; }

function setup(PDO $db, string $staffPassword): void {
    foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/../database/schema.sql')))) as $sql) $db->exec($sql);
    if ($staffPassword !== '') q($db, "INSERT IGNORE INTO users(name,password,role) VALUES('staff',?,'staff')", [password_hash($staffPassword, PASSWORD_DEFAULT)]);
}
