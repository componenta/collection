<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    throw new RuntimeException('Run composer install before checking documentation.');
}

$checked = 0;
foreach (['README.md', 'README.ru.md'] as $name) {
    $markdown = file_get_contents($root . '/' . $name);
    if ($markdown === false) {
        throw new RuntimeException('Cannot read ' . $name);
    }

    $markdown = str_replace("\r\n", "\n", $markdown);
    $count = preg_match_all('~^```php[ \t]*\R~m', $markdown);
    preg_match_all('~^```php[ \t]*\R(.*?)^```[ \t]*\R\R^```text[ \t]*\R(.*?)^```[ \t]*$~ms', $markdown, $examples, PREG_SET_ORDER);
    if ($count === false || $count === 0 || count($examples) !== $count) {
        throw new RuntimeException($name . ' must pair every PHP example with its expected text output.');
    }

    foreach ($examples as $index => [, $code, $expected]) {
        $label = $name . ' example ' . ($index + 1);
        $file = tempnam(sys_get_temp_dir(), 'collection-doc-');
        if ($file === false) {
            throw new RuntimeException('Cannot create a temporary example file.');
        }

        try {
            if (file_put_contents($file, $code) === false) {
                throw new RuntimeException('Cannot write ' . $label);
            }

            // Execute each trusted repository example in a fresh PHP process.
            // No examples are evaluated from external input or user data.
            $process = proc_open(
                [PHP_BINARY, '-d', 'auto_prepend_file=' . $autoload, $file],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
                $pipes,
                $root,
            );
            if (!is_resource($process)) {
                throw new RuntimeException('Cannot execute ' . $label);
            }

            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $status = proc_close($process);

            if ($status !== 0 || $output === false
                || rtrim(str_replace("\r\n", "\n", $output), "\n") !== rtrim($expected, "\n")
            ) {
                throw new RuntimeException($label . " failed (exit $status).\nExpected:\n" . $expected . "\nActual:\n" . $output);
            }

            ++$checked;
            echo "PASS: $label\n";
        } finally {
            unlink($file);
        }
    }
}

printf("%d documentation examples passed.\n", $checked);
