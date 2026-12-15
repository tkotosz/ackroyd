<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\ExitCode;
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
 * they come (each node running LogScript's `follow`), until Ctrl+C. When every node ends before
 * that (or none could start), the follow failed (CLOUD_FAILED), and each node's reason is said.
 * The remote reads are ended on the way out, whatever ends the follow.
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
            foreach ($log->request->logs as $name) {
                $who = $log->byLog ? "node $node ($name)" : "node $node";
                $stream = $this->magentoCloud->stream($target, $this->script->follow($log->request, $name));
                if ($stream instanceof CloudCallFailed) {
                    $failed[] = "$who: $stream->said";
                    continue;
                }
                $streams[] = [$stream, new FollowedNode($node), $log->prefix($node, $name), $who];
            }
        }
        try {
            [$printed, $ended, $stopped] = yield from $this->follow($streams);
        } finally {
            foreach ($streams as [$stream]) {
                $stream->stop();
            }
        }

        return $stopped
            ? $this->said($log, $printed, [...$failed, ...$ended])
            : $this->nothingFollowed($log, $printed, [...$failed, ...$ended]);
    }

    /**
     * @param list<array{RemoteStream, FollowedNode, string, string}> $streams each with the prefix
     *     of its lines and how a message names it
     * @return Generator<int, NewEntries|Waiting, mixed, array{int, list<string>, bool}> how many
     *     entries were printed, the streams that ended on their own (one without the file is no
     *     news: the first read said so), and whether it was stopped (else every stream ended)
     */
    private function follow(array $streams): Generator
    {
        $printed = 0;
        $ended = [];
        $why = [];
        while (count($ended) < count($streams)) {
            $lines = [];
            foreach ($streams as $at => [$stream, $followed, $prefix, $who]) {
                if (isset($ended[$at])) {
                    continue;
                }
                $running = $stream->running();
                foreach ($followed->take($stream->read()) as $entry) {
                    ++$printed;
                    foreach ($entry as $line) {
                        $lines[] = $prefix . $line;
                    }
                }
                if (!$running) {
                    $ended[$at] = true;
                    if ($followed->missing === null) {
                        $why[] = "$who ended (" . $stream->ended() . ')';
                    }
                }
            }
            $answer = yield from Ask::for($lines === [] ? new Waiting() : new NewEntries($lines));
            if ($answer instanceof Stop) {
                return [$printed, $why, true];
            }
            usleep((int) ($this->pollSeconds * 1_000_000));
        }

        return [$printed, $why, false];
    }

    /**
     * Every node ended (or none started) before a Stop: the follow failed, and why is said.
     *
     * @param list<string> $why
     */
    private function nothingFollowed(MergedLog $log, int $printed, array $why): Outcome
    {
        return Outcome::failure(
            sprintf(
                'Following %s ended: no node is followed any more (%d new %s).',
                $log->request->named(),
                $printed,
                $printed === 1 ? 'entry' : 'entries',
            ),
            ...($why === [] ? ['No node had the log to follow.'] : $why),
        )->exitingWith(ExitCode::CLOUD_FAILED);
    }

    /** @param list<string> $failed */
    #[NoThrow]
    private function said(MergedLog $log, int $printed, array $failed): Outcome
    {
        $outcome = new Outcome(Outcome::SUCCESS)->with(
            Tone::Note,
            ...$log->note,
            ...[sprintf(
                'Followed %s on %s: %d new %s.',
                $log->request->named(),
                count($log->targets) === 1 ? 'one node' : count($log->targets) . ' nodes',
                $printed,
                $printed === 1 ? 'entry' : 'entries',
            )],
        );
        $warnings = [...$log->warnings, ...$failed];

        return $warnings === [] ? $outcome : $outcome->with(Tone::Warning, ...$warnings);
    }
}
