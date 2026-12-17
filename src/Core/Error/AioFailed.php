<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** `aio` ended with an error, or printed what Ackroyd can't read. */
final readonly class AioFailed implements DomainError
{
    /**
     * @param string $call what was asked (`config get console`)
     * @param int $exitCode its exit code (0: it printed what can't be read; -1: it didn't run or end)
     * @param string $said its error output (the last lines), or what was wrong with its output
     */
    #[NoThrow]
    public function __construct(public string $call, public int $exitCode, public string $said)
    {
    }
}
