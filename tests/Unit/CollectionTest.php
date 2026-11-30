<?php

declare(strict_types=1);

define('COLLECTION_PEST_TESTS', true);

foreach (require __DIR__ . '/../cases.php' as $name => $case) {
    test($name, function () use ($case): void {
        $case();
    });
}
