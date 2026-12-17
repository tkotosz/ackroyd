<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Tkotosz\NoThrow\NoThrow;

/** The command line, checked: the times in milliseconds, the pattern ready to match. */
final readonly class ActivationsAsked
{
    /** @param string|null $pattern `--grep` as a PCRE pattern with its delimiters */
    #[NoThrow]
    public function __construct(
        public ShowActivationsInput $input,
        public ?int $sinceMs,
        public ?int $untilMs,
        public ?string $pattern,
    ) {
    }

    /** Whether log lines are printed, not the table. */
    #[NoThrow]
    public function logs(): bool
    {
        return $this->input->logs || $this->pattern !== null;
    }
}
