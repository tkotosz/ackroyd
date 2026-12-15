<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** Fastly's API failed: the token rejected, no such version, no answer. */
final readonly class FastlyFailed implements DomainError
{
    /**
     * @param string $call what was asked (`GET /service/<id>/details`)
     * @param int $status the HTTP status (0: no answer)
     * @param string $said Fastly's message, or why there was no answer
     */
    #[NoThrow]
    public function __construct(public string $call, public int $status, public string $said)
    {
    }
}
