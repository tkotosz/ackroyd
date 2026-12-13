<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Ackroyd\Core\Tunnel;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

/** Which tunnels were closed. */
final readonly class SayClosed
{
    /** @param list<Tunnel> $closed */
    #[NoThrow]
    public function __invoke(array $closed): Outcome
    {
        if ($closed === []) {
            return Outcome::success('No tunnels to close.');
        }

        return Outcome::success(...array_map(
            static fn (Tunnel $tunnel): string => "Closed $tunnel->id ($tunnel->kind on port $tunnel->localPort).",
            $closed,
        ));
    }
}
