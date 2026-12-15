<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\EgressUnknown;
use Turnout\Console\Message;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;

/**
 * What the run was, on the error output only (the output is the command's), exiting with the
 * command's exit code: a wrapper (`env`, `timeout`, `egress-proxy run`) passes it through, all of
 * it, the shell's codes from 126 on included.
 */
final readonly class SayRan
{
    public function __invoke(Ran $ran): Outcome
    {
        $proxy = $ran->proxy;
        $tunnel = $proxy->tunnel;
        $egress = $proxy->egress;
        $command = implode(' ', $proxy->input->program);
        $closed = $ran->notClosed === null ? ['The proxy is closed.'] : [];
        $stopped = $ran->stopped ? ['Stopped with Ctrl+C.'] : [];
        $messages = [new Message(Tone::Note, [
            "Ran $command through $tunnel->address"
            . (is_string($egress) ? " (egress IP $egress)" : '')
            . ", with ALL_PROXY={$proxy->url()}: exit code $ran->exitCode"
            . ($ran->exitCode === 127 ? ' (not found, or could not be run)' : '') . '.',
            ...$stopped,
            ...$closed,
        ])];
        if ($egress instanceof EgressUnknown) {
            $messages[] = new Message(
                Tone::Warning,
                ["The egress IP check ($egress->url) failed before it ran: $egress->reason."],
            );
        }
        if ($ran->notClosed !== null) {
            $messages[] = new Message(Tone::Warning, [
                "The proxy $tunnel->id could not be closed (ssh exit code {$ran->notClosed->exitCode}): "
                . "cloud:tunnel:close $tunnel->id closes it.",
            ]);
        }

        return new Outcome(Outcome::SUCCESS, $messages)->passingThrough($ran->exitCode);
    }
}
