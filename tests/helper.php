<?php
/** Small test tools. Every test starts with empty tables in the campus360_test database. */
require_once __DIR__ . '/../src/app.php';
putenv('DB_NAME=' . env('TEST_DB_NAME', 'campus360_test'));
$TESTS = [];
function test(string $name, callable $fn): void { global $TESTS; $TESTS[$name] = $fn; }
function same($expected, $actual): void { if ($expected !== $actual) throw new Exception('expected ' . json_encode($expected) . ', got ' . json_encode($actual)); }
function freshDb(): PDO {
    $db = connect();
    setup($db, '');
    foreach ([...array_keys(FIELDS), 'users'] as $t) $db->exec("TRUNCATE $t");
    setup($db, 'test-only-pass');
    return $db;
}
/** Register (if needed) and log in a user. */
function loginAs(PDO $db, string $name): array {
    $user = [];
    $password = $name === 'staff' ? 'test-only-pass' : 'secret123';
    if ($name !== 'staff') handle($db, 'POST', 'register', ['name' => $name, 'password' => $password], $user);
    handle($db, 'POST', 'login', ['name' => $name, 'password' => $password], $user);
    return $user;
}
function post(PDO $db, array &$user, string $route, array $in = [], ?array $file = null): array { return handle($db, 'POST', $route, $in, $user, $file); }
function get(PDO $db, array $user, string $route, array $in = []): array { return handle($db, 'GET', $route, $in, $user)[1]; }
const DAY = '2030-01-10';
