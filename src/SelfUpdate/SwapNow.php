<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use function Safe\rename;

/**
 * The rename done at once. Only for a phar that is not the one running (the tests): the running
 * one still loads classes from its file afterwards, and would read them from the new one.
 */
final readonly class SwapNow implements Swap
{
    public function swap(string $download, string $phar): void
    {
        rename($download, $phar);
    }
}
