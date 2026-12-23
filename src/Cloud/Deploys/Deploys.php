<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Tkotosz\NoThrow\NoThrow;

/** The latest deploys found, the latest first, and what was asked for: how many, only failed ones. */
final readonly class Deploys
{
    /** @param list<Deploy> $deploys */
    #[NoThrow]
    public function __construct(public array $deploys, public int $limit, public bool $failed)
    {
    }
}
