<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** No action is the one asked for, or several hold it: the ones there are, or those it matched. */
final readonly class NoSuchAction implements DomainError
{
    /** @param list<string> $actions */
    #[NoThrow]
    public function __construct(
        public string $asked,
        public string $namespace,
        public array $actions,
        public bool $several = false,
    ) {
    }
}
