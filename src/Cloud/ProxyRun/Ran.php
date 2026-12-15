<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\Error\TunnelFailed;
use Tkotosz\NoThrow\NoThrow;

/** The command ended: its exit code, whether Ctrl+C ended it, and the proxy closed (or why not). */
final readonly class Ran
{
    #[NoThrow]
    public function __construct(
        public RunProxy $proxy,
        public int $exitCode,
        public bool $stopped,
        public ?TunnelFailed $notClosed,
    ) {
    }
}
