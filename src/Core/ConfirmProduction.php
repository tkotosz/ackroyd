<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Terminal;
use Turnout\Pipeline\Answer;
use Turnout\Pipeline\Effect;

/**
 * "This is a production environment: go on?" Asked by a command before it touches a production
 * environment, unless `--allow-production` was given. The answer: yes or no.
 *
 * @implements Effect<bool>
 */
final readonly class ConfirmProduction implements Effect
{
    /** @param string $what what the command is about to do (`open a tunnel to it`) */
    #[NoThrow]
    public function __construct(public string $environment, public string $what)
    {
    }

    /**
     * Its answer on the terminal: asked when someone is there to answer (Turnout's `Terminal`
     * knows: not with `-n`, nor without a terminal, as an agent or a script runs it); otherwise
     * none, and the command refuses. `--allow-production` is checked before it is ever asked.
     *
     * @return Answer<self>
     */
    #[NoThrow]
    public static function answeredOn(Terminal $terminal): Answer
    {
        return Answer::to(
            self::class,
            static fn (self $question): ?bool
                => $terminal->confirm("$question->environment is a production environment: $question->what?"),
        );
    }
}
