<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/** A request in a mesh's recent ones (`logs/list`): its RayID, when, its status and log level. */
final readonly class RecentRequest
{
    #[NoThrow]
    public function __construct(public string $rayId, public int $timeMs, public ?int $status, public string $level)
    {
    }
}
