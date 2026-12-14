<?php

declare(strict_types=1);

final class FileScanner
{
    private const EXCLUDES = [
        '.git',
        'public/assets/vendor',
        'public/assets/fonts',
        'storage',
        'docs',
        'diagrams',
        'references',
        'tests/manual',
    ];

    private const EXTENSIONS = ['php', 'html', 'css', 'js', 'sql'];

    public function scan(string $rootDir): array
    {
        $root = rtrim(str_replace('\\', '/', $rootDir), '/');
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $item) {
            if (!$item->isFile()) {
                continue;
            }
            $path = str_replace('\\', '/', $item->getPathname());
            $relative = ltrim(substr($path, strlen($root)), '/');
            if ($this->isExcluded($relative)) {
                continue;
            }
            $ext = strtolower($item->getExtension());
            if (in_array($ext, self::EXTENSIONS, true)) {
                $files[] = ['path' => $path, 'relative' => $relative, 'ext' => $ext];
            }
        }
        usort($files, static fn (array $a, array $b): int => strcmp($a['relative'], $b['relative']));
        return $files;
    }

    private function isExcluded(string $relative): bool
    {
        foreach (self::EXCLUDES as $prefix) {
            if ($relative === $prefix || str_starts_with($relative, $prefix . '/')) {
                return true;
            }
        }
        return false;
    }
}
