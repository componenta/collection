<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$fixture = $root . '/tests/TypeErrors/InvalidOperations.php';
$source = file($fixture);
if ($source === false) {
    throw new RuntimeException('Cannot read negative type fixture.');
}

$expected = [];
foreach ($source as $index => $line) {
    if (preg_match('~// expect: ([a-zA-Z.]+)\s*$~', $line, $match) === 1) {
        $expected[] = [$index + 1, $match[1]];
    }
}
if ($expected === []) {
    throw new RuntimeException('No negative type expectations found.');
}

$process = proc_open(
    [
        PHP_BINARY, $root . '/vendor/bin/phpstan', 'analyse',
        '--configuration=' . $root . '/phpstan.neon',
        '--no-progress', '--error-format=json', $fixture,
    ],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
    $pipes,
    $root,
);
if (!is_resource($process)) {
    throw new RuntimeException('Cannot start PHPStan.');
}

fclose($pipes[0]);
$output = stream_get_contents($pipes[1]);
fclose($pipes[1]);
$diagnostics = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$status = proc_close($process);

if ($status !== 1 || $output === false) {
    throw new RuntimeException("Expected PHPStan to reject invalid calls (exit $status).\n" . $diagnostics . "\n" . $output);
}

$data = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
if (($data['errors'] ?? []) !== []) {
    throw new RuntimeException('Unexpected PHPStan infrastructure errors: ' . json_encode($data['errors'], JSON_THROW_ON_ERROR));
}

$actual = [];
foreach ($data['files'] ?? [] as $path => $file) {
    if (realpath($path) !== realpath($fixture)) {
        throw new RuntimeException('Unexpected PHPStan diagnostics in ' . $path);
    }
    foreach ($file['messages'] as $message) {
        $actual[] = [$message['line'], $message['identifier'] ?? 'unknown'];
    }
}
sort($expected);
sort($actual);
if ($expected !== $actual) {
    throw new RuntimeException(
        "Negative type contract mismatch.\nExpected: "
        . json_encode($expected, JSON_THROW_ON_ERROR)
        . "\nActual: " . json_encode($actual, JSON_THROW_ON_ERROR)
        . "\nPHPStan diagnostics:\n" . $output,
    );
}

printf("%d negative type contract checks passed.\n", count($expected));
