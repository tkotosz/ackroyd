<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Tkotosz\NoThrow\NoThrow;

/** Which tunnels to close: one by its id, or all of them. */
final readonly class ChosenTunnels
{
    #[NoThrow]
    public function __construct(public ?string $id)
    {
    }

    #[NoThrow]
    public function all(): bool
    {
        return $this->id === null;
    }
}
