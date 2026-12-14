<?php

declare(strict_types=1);

final class CliPrompt
{
    public function ask(string $label, string $default = ''): string
    {
        $suffix = $default !== '' ? ' [' . $default . ']' : '';
        fwrite(STDOUT, $label . $suffix . ': ');
        $line = fgets(STDIN);
        $value = $line === false ? '' : trim($line);
        return $value === '' ? $default : $value;
    }

    public function askSecret(string $label): string
    {
        fwrite(STDOUT, $label . ': ');
        $line = fgets(STDIN);
        return $line === false ? '' : rtrim($line, "\r\n");
    }

    public function confirm(string $label): bool
    {
        $answer = strtolower($this->ask($label . ' (y/N)', 'n'));
        return $answer === 'y' || $answer === 'yes';
    }
}
