<?php
// Tester: Aleeza
test('BD-01 register once and find donors by group', function (PDO $db) {
    $s = loginAs($db, 'ali');
    $d = ['blood_group' => 'O+', 'phone' => '0300-1234567'];
    same(400, post($db, $s, 'donors', ['phone' => '123456'] + $d)[0]);
    same(400, post($db, $s, 'donors', ['blood_group' => 'Z'] + $d)[0]);
    same(201, post($db, $s, 'donors', $d)[0]);
    same(409, post($db, $s, 'donors', $d)[0]);
    same('ali', get($db, $s, 'donors', ['q' => 'O+'])[0]['owner']);
});
test('BD-02 students see an event only after staff approve it', function (PDO $db) {
    $s = loginAs($db, 'ali'); $staff = loginAs($db, 'staff');
    $id = post($db, $staff, 'donations', ['title' => 'Drive', 'day' => DAY, 'venue' => 'Hall'])[1]['id'];
    same([], get($db, $s, 'donations'));
    same(403, post($db, $s, 'donations/approve', ['id' => $id])[0]);
    same(200, post($db, $staff, 'donations/approve', ['id' => $id])[0]);
    same(1, count(get($db, $s, 'donations')));
});
