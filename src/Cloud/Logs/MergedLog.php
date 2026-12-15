<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The logs' last entries merged, as lines (or, with `--count`, the entries a day as a table), with
 * what to say about them; and what to follow after.
 */
final readonly class MergedLog
{
    /**
     * @param list<string> $lines
     * @param list<string> $note
     * @param list<string> $warnings
     * @param list<Target> $targets
     */
    #[NoThrow]
    public function __construct(
        public LogRequest $request,
        public array $lines,
        public array $note,
        public array $warnings,
        public array $targets,
        public bool $byNode,
        public bool $byLog = false,
        public ?Table $counts = null,
    ) {
    }

    /**
     * What a line of this node and log begins with: its node when more than one is read, its log
     * when more than one is, then `| ` (`2| `, `exception| `, `2 exception| `); nothing when neither.
     */
    #[NoThrow]
    public function prefix(string $node, string $log): string
    {
        $label = trim(($this->byNode ? $node : '') . ' ' . ($this->byLog ? $log : ''));

        return $label === '' ? '' : "$label| ";
    }

    /** The lines (or the counts) as the output, the note and the warnings beside them. */
    #[NoThrow]
    public function outcome(): Outcome
    {
        $outcome = ($this->counts === null ? Outcome::text(...$this->lines) : Outcome::table($this->counts))
            ->with(Tone::Note, ...$this->note);

        return $this->warnings === [] ? $outcome : $outcome->with(Tone::Warning, ...$this->warnings);
    }
}
