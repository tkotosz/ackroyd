<?php

declare(strict_types=1);

namespace Ackroyd\Core\Sql\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * A `/*! … *‍/` or `/*M! … *‍/` comment: MariaDB runs what is inside it, so it could hide a write
 * from the other rules.
 */
final readonly class ExecutableComment implements DomainError
{
    #[NoThrow]
    public function __construct()
    {
    }
}
