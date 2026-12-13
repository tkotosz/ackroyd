<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** `--rows` or `--seconds` below 1. */
final readonly class BadLimit implements DomainError
{
    #[NoThrow]
    public function __construct(public string $option)
    {
    }
}
