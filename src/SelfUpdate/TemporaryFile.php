<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\unlink;

/** A download that is not used, removed: best effort, since a file left behind harms nothing. */
final class TemporaryFile
{
    public static function remove(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        try {
            unlink($file);
        } catch (SafeExceptionInterface) {
            // left behind: named .ackroyd-<random>.phar beside the phar, it is clearly a leftover
        }
    }

    private function __construct()
    {
    }
}
