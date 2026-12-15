<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\ConfirmProduction;
use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ProductionNotConfirmed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Production;
use Ackroyd\Core\Target;
use Generator;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Effects;

/** On a production environment: confirmed in a terminal, or `--allow-production` given. */
final readonly class CheckProduction
{
    #[NoThrow]
    public function __construct(private Production $production)
    {
    }

    /**
     * @return Generator<int, ConfirmProduction, mixed,
     *     RunThroughProxyInput|ProductionNotConfirmed|CloudCallFailed|ToolMissing>
     */
    #[Effects]
    public function __invoke(RunThroughProxyInput $input): Generator
    {
        $stopped = yield from $this->production->check(
            new Target($input->project, $input->environment),
            $input->allowProduction,
            'run a command through a proxy through it',
        );

        return $stopped ?? $input;
    }
}
