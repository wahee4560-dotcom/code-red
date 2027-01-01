<?php
// Tester: Hafsa
test('TF-01 offer, search, request and one staff decision', function (PDO $db) {
    $tutor = loginAs($db, 'sara'); $s = loginAs($db, 'ali'); $staff = loginAs($db, 'staff');
    $offer = post($db, $tutor, 'offers', ['subject' => 'Maths', 'availability' => 'Fridays'])[1]['id'];
    same(1, count(get($db, $s, 'offers', ['q' => 'math'])));
    same(400, post($db, $tutor, 'requests', ['offer_id' => $offer, 'message' => 'Me'])[0]);
    $id = post($db, $s, 'requests', ['offer_id' => $offer, 'message' => 'Help please'])[1]['id'];
    same(403, post($db, $s, 'requests/decide', ['id' => $id, 'value' => 'accepted'])[0]);
    same(400, post($db, $staff, 'requests/decide', ['id' => $id, 'value' => 'maybe'])[0]);
    same(200, post($db, $staff, 'requests/decide', ['id' => $id, 'value' => 'accepted'])[0]);
    same(409, post($db, $staff, 'requests/decide', ['id' => $id, 'value' => 'declined'])[0]);
    same('accepted', get($db, $tutor, 'requests')[0]['status']);
});
