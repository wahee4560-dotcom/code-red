<?php
/** NFR-01: 20 virtual users search report status. Start the site first, then:
 *  php tests/performance.php http://127.0.0.1:8000 name password   (needs the curl extension) */
[, $base, $name, $password] = $argv + [null, 'http://127.0.0.1:8000', '', ''];
$jar = tempnam(sys_get_temp_dir(), 'c');
$c = curl_init("$base/api.php?r=login");
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_POSTFIELDS => ['name' => $name, 'password' => $password], CURLOPT_HTTPHEADER => ['X-Requested-With: campus360']]);
curl_exec($c);
if (curl_getinfo($c, CURLINFO_HTTP_CODE) !== 200) exit("Login failed: register this user first\n");
$cookie = curl_getinfo($c, CURLINFO_COOKIELIST)[0] ?? '';
$parts = explode("\t", $cookie);
$times = []; $errors = 0;
for ($round = 0; $round < 5; $round++) {
    $multi = curl_multi_init(); $all = [];
    for ($i = 0; $i < 20; $i++) {
        $h = curl_init("$base/api.php?r=reports&q=CF");
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIE => $parts[5] . '=' . $parts[6]]);
        curl_multi_add_handle($multi, $h); $all[] = $h;
    }
    do { curl_multi_exec($multi, $running); curl_multi_select($multi); } while ($running);
    foreach ($all as $h) { $times[] = curl_getinfo($h, CURLINFO_TOTAL_TIME); if (curl_getinfo($h, CURLINFO_HTTP_CODE) !== 200) $errors++; }
}
sort($times);
printf("NFR-01: %d requests, 95%% within %.3f s, slowest %.3f s, errors %d\n", count($times), $times[(int)ceil(count($times) * .95) - 1], end($times), $errors);
