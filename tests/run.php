<?php
/* Runs every test: C:\xampp\php\php.exe tests\run.php  (Apache and MariaDB must be running) */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$failed = [];
foreach (glob(__DIR__ . '/*.php') as $file) {
    if (in_array(basename($file), ['run.php', 'lib.php'], true)) continue;
    echo basename($file, '.php') . "\n";
    passthru('"' . PHP_BINARY . '" "' . $file . '"', $code);
    if ($code !== 0) $failed[] = basename($file);
}
echo $failed ? "\nFAILED: " . implode(', ', $failed) . "\n" : "\nAll tests passed.\n";
exit($failed ? 1 : 0);
