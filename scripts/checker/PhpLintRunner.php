<?php

declare(strict_types=1);

final class PhpLintRunner
{
    public function lint(string $path): ?string
    {
        $php = PHP_BINARY;
        if ($php === '' || !is_executable($php)) {
            return 'PHP executable unavailable';
        }
        $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open([$php, '-l', $path], $spec, $pipes);
        if (!is_resource($proc)) {
            return 'Failed to start php -l';
        }
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return proc_close($proc) === 0 ? null : trim($out);
    }
}
