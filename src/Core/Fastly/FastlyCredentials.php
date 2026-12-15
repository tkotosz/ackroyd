<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use SensitiveParameter;
use Tkotosz\NoThrow\NoThrow;

/** An environment's Fastly service and its API token: held in memory for one run, never written or printed. */
final readonly class FastlyCredentials
{
    #[NoThrow]
    public function __construct(
        public string $serviceId,
        #[SensitiveParameter]
        public string $token,
    ) {
    }
}
