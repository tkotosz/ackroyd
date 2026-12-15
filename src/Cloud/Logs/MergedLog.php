<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

/** The log's last entries merged, as lines, with what to say about them; and what to follow after. */
final readonly class MergedLog
{
    /**
     * @param list<string> $lines
     * @param list<Target> $targets
     */
    #[NoThrow]
    public function __construct(
        public LogRequest $request,
        public array $lines,
        public string $note,
        public ?string $warning,
        public array $targets,
        public bool $prefixed,
    ) {
    }

    /** The lines as the output, the note and the warning beside them. */
    #[NoThrow]
    public function outcome(): Outcome
    {
        $outcome = Outcome::text(...$this->lines)->with(Tone::Note, $this->note);

        return $this->warning === null ? $outcome : $outcome->with(Tone::Warning, $this->warning);
    }
}
