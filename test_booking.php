<?php
// Tester: Aliza Kashif
const B = ['place' => 'Classroom', 'day' => DAY, 'slot' => '09:00'];
test('SB-01 capacity is checked and free places are shown', function (PDO $db) {
    $a = loginAs($db, 'ali'); $b = loginAs($db, 'sara');
    same(201, post($db, $a, 'bookings', B)[0]);
    same(409, post($db, $b, 'bookings', B)[0]);
    $row = array_values(array_filter(get($db, $a, 'slots', ['day' => DAY]), fn($r) => $r['place'] === 'Classroom' && $r['slot'] === '09:00'))[0];
    same(0, $row['free']);
});
test('SB-02 only the owner cancels, then the place is free', function (PDO $db) {
    $a = loginAs($db, 'ali'); $b = loginAs($db, 'sara');
    $id = post($db, $a, 'bookings', B)[1]['id'];
    same(403, post($db, $b, 'bookings/cancel', ['id' => $id])[0]);
    same(200, post($db, $a, 'bookings/cancel', ['id' => $id])[0]);
    same(201, post($db, $b, 'bookings', B)[0]);
    same(400, post($db, $a, 'bookings', ['slot' => '10:00'] + B)[0]);
});
