<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use DateTimeImmutable;
use Tkotosz\NoThrow\NoThrow;

/** A piece of the time asked for, as the API takes it: from one to 30 minutes long. */
final readonly class Window
{
    #[NoThrow]
    public function __construct(public DateTimeImmutable $from, public DateTimeImmutable $to)
    {
    }
}
