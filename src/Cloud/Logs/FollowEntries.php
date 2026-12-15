<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Tkotosz\NoThrow\NoThrow;

/**
 * `--follow`: every node's new entries printed as they come (each yielded as a report), until
 * Ctrl+C.
 *
 * Not ported yet: gives NotPortedYet (PORTING.md); CheckLogOptions names it for `--follow`.
 */
final readonly class FollowEntries
{
    #[NoThrow]
    public function __invoke(LogNodes $nodes): NotPortedYet
    {
        return new NotPortedYet(self::class);
    }
}
