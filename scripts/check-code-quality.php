<?php

declare(strict_types=1);

require_once __DIR__ . '/checker/FileScanner.php';
require_once __DIR__ . '/checker/PhpLintRunner.php';
require_once __DIR__ . '/checker/PhpRules.php';
require_once __DIR__ . '/checker/TextRules.php';

$rootDir = dirname(__DIR__);
$scanner = new FileScanner();
$phpRules = new PhpRules();
$textRules = new TextRules();

$files = $scanner->scan($rootDir);
$violations = [];

foreach ($files as $file) {
    $content = file_get_contents($file['path']);
    if ($content === false) {
        $violations[] = ['file' => $file['relative'], 'rule' => 'read-error', 'detail' => 'Unable to read file'];
        continue;
    }
    foreach ($textRules->check($file['relative'], $file['ext'], $content) as $error) {
        $violations[] = $error;
    }
    if ($file['ext'] === 'php') {
        foreach ($phpRules->check($file['path'], $file['relative'], $content) as $error) {
            $violations[] = $error;
        }
    }
}

foreach ($violations as $violation) {
    fwrite(
        STDOUT,
        sprintf("[FAIL] %s | %s | %s\n", $violation['file'], $violation['rule'], $violation['detail'])
    );
}

$summary = sprintf(
    "Checked %d files: %d violations\n",
    count($files),
    count($violations)
);
fwrite(STDOUT, $summary);

exit(count($violations) > 0 ? 1 : 0);
