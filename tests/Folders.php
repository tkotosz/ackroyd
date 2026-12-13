<?php

declare(strict_types=1);

namespace Ackroyd\Tests;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

use function Safe\mkdir;
use function Safe\rmdir;
use function Safe\scandir;
use function Safe\unlink;

/** Temporary folders for a test, removed with what is in them. */
final class Folders
{
    public static function make(string $name): string
    {
        $folder = sys_get_temp_dir() . "/ackroyd-test-$name-" . bin2hex(random_bytes(4));
        mkdir($folder, 0o700, true);

        return $folder;
    }

    public static function remove(string $folder): void
    {
        if (!is_dir($folder)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if (!$item instanceof SplFileInfo) {
                continue;
            }
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($folder);
    }

    /** @return list<string> the names in a folder, `.` and `..` left out */
    public static function names(string $folder): array
    {
        return array_values(array_diff(scandir($folder), ['.', '..']));
    }

    public static function fake(string $tool): string
    {
        return __DIR__ . "/Fake/$tool";
    }
}
