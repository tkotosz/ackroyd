<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** `aio` has no login Ackroyd can use: never logged in, or its login (and refresh token) expired. */
final readonly class NotLoggedIn implements DomainError
{
    /** @param string $why what was found (`aio's login expired`) */
    #[NoThrow]
    public function __construct(public string $why)
    {
    }
}
