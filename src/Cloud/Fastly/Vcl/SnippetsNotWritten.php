<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The snippets could not be written to the folder asked for. */
final readonly class SnippetsNotWritten implements DomainError
{
    #[NoThrow]
    public function __construct(public string $folder, public string $reason)
    {
    }
}
