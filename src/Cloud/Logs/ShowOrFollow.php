<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\RemoteStream;
use Generator;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Pipeline\Ask;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Stop;
use Turnout\Pipeline\Waiting;

/**
 * The merged entries printed; with `--follow`, printed at once, then every node's new entries as
 * they come (each node running LogScript's `follow`), until Ctrl+C or every node has ended. The
 * remote reads are ended on the way out, whatever ends the follow.
 */
final readonly class ShowOrFollow
{
    #[NoThrow]
    public function __construct(
        private MagentoCloud $magentoCloud,
        private LogScript $script,
        private float $pollSeconds = 0.2,
    ) {
    }

    /** @return Generator<int, NewEntries|Waiting, mixed, Outcome> */
    #[Effects]
    public function __invoke(MergedLog $log): Generator
    {
        if (!$log->request->follow) {
            return $log->outcome();
        }
        if ($log->lines !== [] && (yield from Ask::for(new NewEntries($log->lines))) instanceof Stop) {
            return $this->said($log, 0, []);
        }
        $streams = [];
        $failed = [];
        foreach ($log->targets as $target) {
            $node = $target->instance ?? '1';
            $stream = $this->magentoCloud->stream($target, $this->script->follow($log->request));
            if ($stream instanceof CloudCallFailed) {
                $failed[] = "node $node: $stream->said";
                continue;
            }
            $streams[$node] = [$stream, new FollowedNode($node)];
        }
        try {
            [$printed, $ended] = yield from $this->follow($log, $streams);
        } finally {
            foreach ($streams as [$stream]) {
                $stream->stop();
            }
        }

        return $this->said($log, $printed, [...$failed, ...$ended]);
    }

    /**
     * @param array<string, array{RemoteStream, FollowedNode}> $streams
     * @return Generator<int, NewEntries|Waiting, mixed, array{int, list<string>}> how many entries
     *     were printed, and the nodes that ended on their own (one without the file is no news:
     *     the first read said so)
     */
    private function follow(MergedLog $log, array $streams): Generator
    {
        $printed = 0;
        $ended = [];
        $why = [];
        while (count($ended) < count($streams)) {
            $lines = [];
            foreach ($streams as $node => [$stream, $followed]) {
                if (isset($ended[$node])) {
                    continue;
                }
                $running = $stream->running();
                foreach ($followed->take($stream->read()) as $entry) {
                    ++$printed;
                    foreach ($entry as $line) {
                        $lines[] = $log->prefixed ? "$node| $line" : $line;
                    }
                }
                if (!$running) {
                    $ended[$node] = true;
                    if ($followed->missing === null) {
                        $why[] = "node $node ended (" . $stream->ended() . ')';
                    }
                }
            }
            $answer = yield from Ask::for($lines === [] ? new Waiting() : new NewEntries($lines));
            if ($answer instanceof Stop) {
                break;
            }
            usleep((int) ($this->pollSeconds * 1_000_000));
        }

        return [$printed, $why];
    }

    /** @param list<string> $failed */
    #[NoThrow]
    private function said(MergedLog $log, int $printed, array $failed): Outcome
    {
        $outcome = new Outcome(Outcome::SUCCESS)->with(
            Tone::Note,
            $log->note,
            sprintf(
                'Followed %s on %s: %d new %s.',
                $log->request->log,
                count($log->targets) === 1 ? 'one node' : count($log->targets) . ' nodes',
                $printed,
                $printed === 1 ? 'entry' : 'entries',
            ),
        );
        if ($log->warning !== null) {
            $outcome = $outcome->with(Tone::Warning, $log->warning);
        }

        return $failed === [] ? $outcome : $outcome->with(Tone::Warning, ...$failed);
    }
}
