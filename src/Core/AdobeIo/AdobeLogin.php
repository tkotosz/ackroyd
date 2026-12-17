<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use SensitiveParameter;
use Tkotosz\NoThrow\NoThrow;

/** `aio`'s login (its IMS access token): held in memory for one run, never written or printed. */
final readonly class AdobeLogin
{
    #[NoThrow]
    public function __construct(
        #[SensitiveParameter]
        public string $token,
    ) {
    }
}
