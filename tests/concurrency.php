<?php
/** 20 students try to book the last classroom place at the same moment.
 *  Start the site, then: php tests/concurrency.php http://127.0.0.1:8000   (needs curl) */
$base = $argv[1] ?? 'http://127.0.0.1:8000';
function request(string $url, array $data, string $jar) {
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar,
        CURLOPT_POSTFIELDS => $data, CURLOPT_HTTPHEADER => ['X-Requested-With: campus360']]);
    return $c;
}
$day = date('Y-m-d', strtotime('+' . random_int(30, 3000) . ' days'));
$multi = curl_multi_init(); $all = [];
for ($i = 0; $i < 20; $i++) {
    $jar = tempnam(sys_get_temp_dir(), 'c');
    $login = ['name' => "race$i", 'password' => 'secret123'];
    foreach (['register', 'login'] as $r) { $c = request("$base/api.php?r=$r", $login, $jar); curl_exec($c); curl_close($c); }
    $all[] = $c = request("$base/api.php?r=bookings", ['place' => 'Classroom', 'day' => $day, 'slot' => '09:00'], $jar);
}
foreach ($all as $c) curl_multi_add_handle($multi, $c);
do { curl_multi_exec($multi, $running); curl_multi_select($multi); } while ($running);
$codes = array_count_values(array_map(fn($c) => curl_getinfo($c, CURLINFO_HTTP_CODE), $all));
printf("20 simultaneous bookings: %d accepted, %d refused\n", $codes[201] ?? 0, $codes[409] ?? 0);
exit(($codes[201] ?? 0) === 1 && ($codes[409] ?? 0) === 19 ? 0 : 1);
