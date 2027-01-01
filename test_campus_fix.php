<?php
// Tester: Wahee Saif
test('CF-01 report gets a unique reference and can be tracked', function (PDO $db) {
    $s = loginAs($db, 'ali');
    [$code, $data] = post($db, $s, 'reports', ['category' => 'AC', 'location' => 'Room 2', 'description' => 'Broken']);
    same(201, $code);
    same(1, preg_match('/^CF-[0-9A-F]{8}$/', $data['ref']));
    same('open', get($db, $s, 'reports')[0]['status']);
    same([], get($db, loginAs($db, 'sara'), 'reports'));
});
test('CF-02 only staff change status and the student is notified', function (PDO $db) {
    $s = loginAs($db, 'ali'); $staff = loginAs($db, 'staff');
    $id = post($db, $s, 'reports', ['category' => 'AC', 'location' => 'Room 2', 'description' => 'Broken'])[1]['id'];
    same(403, post($db, $s, 'reports/status', ['id' => $id, 'value' => 'fixed'])[0]);
    same(400, post($db, $staff, 'reports/status', ['id' => $id, 'value' => 'done'])[0]);
    same(200, post($db, $staff, 'reports/status', ['id' => $id, 'value' => 'fixed'])[0]);
    same(1, count(get($db, $s, 'notifications')));
});
test('CF-03 missing and over-long fields, and a wrong photo type, are refused', function (PDO $db) {
    $s = loginAs($db, 'ali');
    $r = ['category' => 'AC', 'location' => 'Room 2', 'description' => str_repeat('x', 500)];
    same(201, post($db, $s, 'reports', $r)[0]);
    same(400, post($db, $s, 'reports', ['description' => str_repeat('x', 501)] + $r)[0]);
    same(400, post($db, $s, 'reports', ['location' => ' '] + $r)[0]);
    same(400, post($db, $s, 'reports', $r, ['error' => UPLOAD_ERR_OK, 'tmp_name' => __FILE__])[0]);
});
test('CF-04 a report can be found by its reference number', function (PDO $db) {
    $s = loginAs($db, 'ali');
    $r = ['category' => 'AC', 'location' => 'Room 2', 'description' => 'Broken'];
    $ref = post($db, $s, 'reports', $r)[1]['ref'];
    post($db, $s, 'reports', $r);
    $found = get($db, $s, 'reports', ['q' => $ref]);
    same(1, count($found));
    same($ref, $found[0]['ref']);
});
