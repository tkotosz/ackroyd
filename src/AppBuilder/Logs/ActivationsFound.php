<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\Activation;
use Tkotosz\NoThrow\NoThrow;

/**
 * The activations found, newest first; whether there were more than the limit, and whether
 * `--errors` stopped looking before finding as many as asked (it scans the latest ones only).
 */
final readonly class ActivationsFound
{
    /** @param list<Activation> $activations */
    #[NoThrow]
    public function __construct(
        public ActivationsTarget $target,
        public array $activations,
        public bool $more,
        public int $scanned,
        public bool $scanStopped,
    ) {
    }
}
