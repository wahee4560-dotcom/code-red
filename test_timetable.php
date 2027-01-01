<?php
// Tester: Haleema Umar
test('TT-01 add and remove own class; clashes and bad times refused', function (PDO $db) {
    $s = loginAs($db, 'ali'); $other = loginAs($db, 'sara');
    $c = ['weekday' => 'Monday', 'start_time' => '09:00', 'subject' => 'SETAP'];
    $id = post($db, $s, 'classes', $c)[1]['id'];
    same(409, post($db, $s, 'classes', $c)[0]);
    same(400, post($db, $s, 'classes', ['start_time' => '24:00'] + $c)[0]);
    same(400, post($db, $s, 'classes', ['weekday' => 'Sunday'] + $c)[0]);
    same(403, post($db, $other, 'classes/remove', ['id' => $id])[0]);
    same(200, post($db, $s, 'classes/remove', ['id' => $id])[0]);
});
test('TT-02 only staff publish events, never in the past', function (PDO $db) {
    $e = ['title' => 'Exam week', 'day' => DAY];
    $s = loginAs($db, 'ali'); $staff = loginAs($db, 'staff');
    same(403, post($db, $s, 'events', $e)[0]);
    same(201, post($db, $staff, 'events', $e)[0]);
    same(201, post($db, $staff, 'events', ['day' => date('Y-m-d')] + $e)[0]);
    same(400, post($db, $staff, 'events', ['day' => date('Y-m-d', strtotime('-1 day'))] + $e)[0]);
    same(400, post($db, $staff, 'events', ['day' => '2030-02-30'] + $e)[0]);
});
