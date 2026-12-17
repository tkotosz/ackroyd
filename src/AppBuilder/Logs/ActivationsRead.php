<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Tkotosz\NoThrow\NoThrow;

/** The activations found, with the failed ones' errors and (when printed) every one's log lines. */
final readonly class ActivationsRead
{
    /**
     * @param array<string, string> $errors by activation id: what a failed one gave as its error, if anything
     * @param array<string, list<string>> $logs by activation id: its log lines
     */
    #[NoThrow]
    public function __construct(public ActivationsFound $found, public array $errors, public array $logs)
    {
    }
}
