<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\Tunnels;
use Generator;
use RuntimeException;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Ask;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Stop;
use Turnout\Pipeline\Waiting;

/**
 * The command run with the proxy in `ALL_PROXY` (and `all_proxy`; `NO_PROXY` keeps localhost
 * direct), on this terminal: its input, output and error output are the command's. It is run
 * without a shell, its arguments as given. Ctrl+C reaches it as it reaches any program in the
 * terminal; this run waits for it to end (5 seconds, then ends it), and closes the proxy whatever
 * happened.
 */
final readonly class RunCommand
{
    #[NoThrow]
    public function __construct(private Tunnels $tunnels, private float $graceSeconds = 5.0)
    {
    }

    /**
     * @return Generator<int, Waiting, mixed, Ran>
     * @throws RuntimeException when the proxy can't be forgotten in ~/.ackroyd
     */
    #[Effects]
    public function __invoke(RunProxy $proxy): Generator
    {
        $url = $proxy->url();
        $environment = [
            ...getenv(),
            'ALL_PROXY' => $url,
            'all_proxy' => $url,
            'NO_PROXY' => 'localhost,127.0.0.1',
            'no_proxy' => 'localhost,127.0.0.1',
        ];
        try {
            // Safe's proc_open takes one string, run by a shell; a list runs no shell
            // @phpstan-ignore theCodingMachineSafe.function
            $process = @proc_open(
                $proxy->input->program,
                [0 => STDIN, 1 => STDOUT, 2 => STDERR],
                $pipes,
                null,
                $environment,
            );
            [$code, $stopped] = $process === false ? [127, false] : yield from $this->wait($process);
        } finally {
            $closed = $this->tunnels->close($proxy->tunnel->id);
        }

        return new Ran($proxy, $code, $stopped, $closed instanceof TunnelFailed ? $closed : null);
    }

    /**
     * @param resource $process
     * @return Generator<int, Waiting, mixed, array{int, bool}> its exit code (128 + the signal
     *     that ended it), and whether Ctrl+C was pressed
     */
    private function wait($process): Generator
    {
        $stopped = false;
        $endAt = INF;
        while (true) {
            $status = proc_get_status($process);
            if (!$status['running']) {
                // -1 here is no failure: the exit status was read above; Safe's version would throw
                // @phpstan-ignore theCodingMachineSafe.function
                proc_close($process);

                return [$status['signaled'] ? 128 + $status['termsig'] : $status['exitcode'], $stopped];
            }
            if (!$stopped && (yield from Ask::for(new Waiting())) instanceof Stop) {
                $stopped = true;
                $endAt = microtime(true) + $this->graceSeconds;
            }
            if (microtime(true) > $endAt) {
                proc_terminate($process);
                $endAt = INF;
            }
            usleep(50_000);
        }
    }
}
