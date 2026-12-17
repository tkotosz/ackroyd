<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Safe\Exceptions\SafeExceptionInterface;

/**
 * Puts a checked download in place of the phar running: a rename, atomic on one file system (a run
 * started meanwhile gets the old or the new phar, never half of one).
 */
interface Swap
{
    /** @throws SafeExceptionInterface the rename failed (only when it is done at once) */
    public function swap(string $download, string $phar): void;
}
