<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The admin page did not answer through the tunnel, or did not take the login. */
final readonly class LoginFailed implements DomainError
{
    /** @param bool $closed whether the tunnel, opened by this run, was closed again */
    #[NoThrow]
    public function __construct(public string $url, public string $reason, public bool $closed)
    {
    }
}
