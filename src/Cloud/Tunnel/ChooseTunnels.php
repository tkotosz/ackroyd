<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Tkotosz\NoThrow\NoThrow;

/** An id, or `--all`: exactly one of them. */
final readonly class ChooseTunnels
{
    #[NoThrow]
    public function __invoke(CloseTunnelInput $input): ChosenTunnels|NothingChosen
    {
        $hasId = $input->id !== null && $input->id !== '';
        if ($hasId === $input->all) {
            return new NothingChosen();
        }

        return new ChosenTunnels($hasId ? $input->id : null);
    }
}
