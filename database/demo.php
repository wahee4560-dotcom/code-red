<?php
/** Prepare the database with sample data for a demo: php database/demo.php YourStaffPassword */
require __DIR__ . '/../src/app.php';
$password = $argv[1] ?? '';
if (strlen($password) < 6) exit("Usage: php database/demo.php <staff password, 6+ characters>\n");
$db = connect();
setup($db, $password);
if (q($db, 'SELECT COUNT(*) FROM events')->fetchColumn() == 0) {
    $staff = []; handle($db, 'POST', 'login', ['name' => 'staff', 'password' => $password], $staff);
    if (!$staff) exit("The staff account already exists with a different password.\n");
    $day = fn(int $n) => date('Y-m-d', strtotime("+$n days"));
    handle($db, 'POST', 'events', ['title' => 'Exam week begins', 'day' => $day(14)], $staff);
    handle($db, 'POST', 'events', ['title' => 'Career fair', 'day' => $day(21)], $staff);
    handle($db, 'POST', 'donations', ['title' => 'Winter blood drive', 'day' => $day(10), 'venue' => 'Main hall'], $staff);
}
echo "Demo data ready. Log in as staff with your password.\n";
