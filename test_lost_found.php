<?php
// Tester: Eman
const ITEM = ['kind' => 'lost', 'item' => 'Blue bag', 'place' => 'Library', 'contact' => 'ali@uni'];
test('LF-01 post with a photo and search', function (PDO $db) {
    $s = loginAs($db, 'ali');
    $png = tempnam(sys_get_temp_dir(), 'p');
    file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    same(201, post($db, $s, 'items', ITEM, ['error' => UPLOAD_ERR_OK, 'tmp_name' => $png])[0]);
    $found = get($db, $s, 'items', ['q' => 'bag']);
    same(1, count($found));
    same(true, str_ends_with($found[0]['photo'], '.png'));
    same([], get($db, $s, 'items', ['q' => 'phone']));
    unlink(__DIR__ . '/../public/uploads/' . $found[0]['photo']);
    unlink($png);
});
test('LF-02 invalid type refused; only staff mark returned', function (PDO $db) {
    $s = loginAs($db, 'ali'); $staff = loginAs($db, 'staff');
    same(400, post($db, $s, 'items', ['kind' => 'stolen'] + ITEM)[0]);
    $id = post($db, $s, 'items', ITEM)[1]['id'];
    same(403, post($db, $s, 'items/returned', ['id' => $id])[0]);
    same(200, post($db, $staff, 'items/returned', ['id' => $id])[0]);
    same('returned', get($db, $s, 'items')[0]['status']);
});
