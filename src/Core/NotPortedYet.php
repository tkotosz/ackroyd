<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * A step of the skeleton that does nothing yet: it names what it will do, and gives this error
 * until it is ported (PORTING.md). Every command answers it with `ReportNotPorted`.
 */
final readonly class NotPortedYet implements DomainError
{
    /** @param class-string $step the step that is not ported */
    #[NoThrow]
    public function __construct(public string $step)
    {
    }

    /** The step's short name: `FindRabbitMq`. */
    #[NoThrow]
    public function stepName(): string
    {
        $parts = explode('\\', $this->step);

        return end($parts);
    }
}
