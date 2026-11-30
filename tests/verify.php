<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$cases = require __DIR__ . '/cases.php';
$failed = 0;
foreach ($cases as $name => $case) {
    try {
        $case();
        echo "PASS: $name\n";
    } catch (Throwable $error) {
        ++$failed;
        fwrite(STDERR, "FAIL: $name\n$error\n");
    }
}
printf("%d scenarios, %d failed\n", count($cases), $failed);
exit($failed === 0 ? 0 : 1);
