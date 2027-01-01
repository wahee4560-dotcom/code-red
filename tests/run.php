<?php
/** Run all tests: php tests/run.php   (coverage is shown if the pcov extension is installed) */
$cov = function_exists('pcov\start');
if ($cov) \pcov\start();
require __DIR__ . '/helper.php';
foreach (glob(__DIR__ . '/test_*.php') as $file) require $file;
$failed = 0;
foreach ($TESTS as $name => $fn) {
    try { $fn(freshDb()); echo "PASS  $name\n"; }
    catch (Throwable $e) { $failed++; echo "FAIL  $name: {$e->getMessage()}\n"; }
}
echo "\n" . (count($TESTS) - $failed) . '/' . count($TESTS) . " tests passed\n";
if ($cov) {
    \pcov\stop();
    foreach (\pcov\collect() as $file => $lines) if (str_contains($file, '/src/')) {
        $run = count(array_filter($lines, fn($v) => $v > 0));
        $all = count(array_filter($lines, fn($v) => $v !== 0));
        printf("Line coverage %s: %d/%d (%.1f%%)\n", basename($file), $run, $all, 100 * $run / $all);
    }
}
exit($failed ? 1 : 0);
