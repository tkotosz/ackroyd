<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No tunnel Ackroyd started has this id. */
final readonly class TunnelNotFound implements DomainError
{
    #[NoThrow]
    public function __construct(public string $id)
    {
    }
}
