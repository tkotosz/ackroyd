<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** The workspace has no I/O Runtime namespace: not an App Builder workspace, or Runtime not enabled. */
final readonly class NoRuntime implements DomainError
{
    /** @param string $workspace the workspace, as it is named (`project Menu API, workspace Stage`) */
    #[NoThrow]
    public function __construct(public string $workspace)
    {
    }
}
