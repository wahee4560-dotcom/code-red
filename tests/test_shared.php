<?php
// Tester: All members (login and access)
test('GEN-01 register and log in boundaries', function (PDO $db) {
    $u = [];
    same(400, post($db, $u, 'register', ['name' => 'a', 'password' => '12345'])[0]);
    same(201, post($db, $u, 'register', ['name' => 'a', 'password' => '123456'])[0]);
    same(409, post($db, $u, 'register', ['name' => 'a', 'password' => '123456'])[0]);
    same(401, post($db, $u, 'login', ['name' => 'a', 'password' => 'wrong!'])[0]);
    same(401, post($db, $u, 'reports')[0]);
});
test('GEN-02 unknown addresses, records and SQL text are handled safely', function (PDO $db) {
    $s = loginAs($db, "x'; DROP TABLE users;--");
    same(404, post($db, $s, 'nothing')[0]);
    same(404, post($db, $s, 'items/returned', ['id' => 99])[0]);
    same(403, post($db, $s, 'notifications')[0]);
    same(200, handle($db, 'GET', 'me', [], $s)[0]);
    same(200, post($db, $s, 'logout')[0]);
});
