<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

/**
 * A command running on an instance over `magento-cloud ssh`, read as it prints (a log followed).
 * Started in a process group of its own when `setsid` is there, so stopping it ends `ssh` and
 * whatever it started, not only `magento-cloud`; and Ctrl+C in the terminal reaches Ackroyd alone,
 * which stops it.
 */
final readonly class RemoteStream
{
    #[NoThrow]
    public function __construct(private Process $process, private bool $ownGroup)
    {
    }

    /** What it printed since the last read. */
    public function read(): string
    {
        try {
            return $this->process->getIncrementalOutput();
        } catch (ExceptionInterface) {
            return '';
        }
    }

    public function running(): bool
    {
        return $this->process->isRunning();
    }

    /** Why it ended: its exit code and the last lines of its error output. */
    public function ended(): string
    {
        $said = trim($this->process->getErrorOutput());
        $lines = array_slice(explode("\n", $said), -3);

        return 'exit code ' . (int) $this->process->getExitCode() . ($said === '' ? '' : ': ' . implode(' ', $lines));
    }

    /** Ended: its whole process group asked to end, then the process itself. */
    public function stop(): void
    {
        $pid = $this->process->getPid();
        if ($this->ownGroup && $pid !== null && function_exists('posix_kill')) {
            // false is no failure here: the group has ended already; Safe's version would throw
            // @phpstan-ignore theCodingMachineSafe.function
            posix_kill(-$pid, 15);
        }
        try {
            $this->process->stop(2);
        } catch (ExceptionInterface) {
            // already ended
        }
    }
}
