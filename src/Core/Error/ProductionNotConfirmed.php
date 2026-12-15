<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The environment is a production one, and going on was not confirmed. */
final readonly class ProductionNotConfirmed implements DomainError
{
    /** @param bool $refused whether someone answered no (else: nobody could answer) */
    #[NoThrow]
    public function __construct(public string $environment, public bool $refused)
    {
    }
}
