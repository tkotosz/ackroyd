<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `appbuilder:logs [--action] [--since] [--until] [--errors] [--grep]` */
final readonly class ShowActivationsInput
{
    #[NoThrow]
    public function __construct(
        #[Option('Only this action')]
        public ?string $action = null,
        #[Option('From this time')]
        public ?string $since = null,
        #[Option('Up to this time')]
        public ?string $until = null,
        #[Option('Only failed activations')]
        public bool $errors = false,
        #[Option('Only log lines matching this (a regular expression)')]
        public ?string $grep = null,
    ) {
    }
}
