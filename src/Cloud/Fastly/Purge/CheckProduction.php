<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\ConfirmProduction;
use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ProductionNotConfirmed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Production;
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

    /** @return Generator<int, ConfirmProduction, mixed, PurgeAsked|ProductionNotConfirmed|CloudCallFailed|ToolMissing> */
    #[Effects]
    public function __invoke(PurgeAsked $asked): Generator
    {
        $stopped = yield from $this->production->check(
            $asked->target,
            $asked->input->allowProduction,
            "purge {$asked->what()} from its Fastly cache",
        );

        return $stopped ?? $asked;
    }
}
