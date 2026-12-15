<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** What was asked for is not there: a subroutine not in the VCL, or no active version. */
final readonly class NotInVcl implements DomainError
{
    #[NoThrow]
    public function __construct(public string $what)
    {
    }
}
