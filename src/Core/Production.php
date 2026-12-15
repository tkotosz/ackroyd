<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ProductionNotConfirmed;
use Ackroyd\Core\Error\ToolMissing;
use Generator;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Ask;

/**
 * The production guard: on an environment whose type is production (the API's word, not its
 * name), a command goes on only when `--allow-production` was given or the question
 * (ConfirmProduction) is answered yes. Other environments go on without a question.
 */
final readonly class Production
{
    public const string TYPE = 'production';

    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    /**
     * For a step marked #[Effects]: `$stopped = yield from $production->check(...)`.
     *
     * @param bool $allowed `--allow-production`
     * @param string $what what the command is about to do, for the question
     * @return Generator<int, ConfirmProduction, mixed, ProductionNotConfirmed|CloudCallFailed|ToolMissing|null>
     *         null: go on
     */
    public function check(Target $target, bool $allowed, string $what): Generator
    {
        $type = $this->magentoCloud->environmentType($target);
        if (!is_string($type)) {
            return $type;
        }
        if ($type !== self::TYPE || $allowed) {
            return null;
        }
        $environment = $target->environment ?? 'This environment';
        $confirmed = yield from Ask::for(new ConfirmProduction($environment, $what));

        return $confirmed === true ? null : new ProductionNotConfirmed($environment, $confirmed === false);
    }
}
