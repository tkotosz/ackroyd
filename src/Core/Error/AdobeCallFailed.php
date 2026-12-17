<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** One of Adobe's APIs (the Developer Console's, API Mesh's) failed: the login refused, no answer, … */
final readonly class AdobeCallFailed implements DomainError
{
    /**
     * @param string $call what was asked (`GET /console/organizations`), never with a token or a signature
     * @param int $status the HTTP status (0: no answer)
     * @param string $said the API's message, or why there was no answer
     * @param bool $withLogin whether `aio`'s login was sent (not to a presigned URL, which carries its own)
     */
    #[NoThrow]
    public function __construct(
        public string $call,
        public int $status,
        public string $said,
        public bool $withLogin = true,
    ) {
    }
}
