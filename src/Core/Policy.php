<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Command;
use Turnout\Console\Guard;
use Turnout\Console\Outcome;

/**
 * Which kinds of command may run, asked by Turnout before any command's pipeline: every kind,
 * unless `ACKROYD_ALLOW` names some (`read,tunnel`). A command must say its kind (a `Kind` tag);
 * one that doesn't is refused too. A guardrail for agents: the real boundary is the account the
 * agent uses.
 */
final readonly class Policy implements Guard
{
    /** @param string|null $allow `ACKROYD_ALLOW`: kinds separated by commas; null or empty allows every kind */
    #[NoThrow]
    public function __construct(private ?string $allow)
    {
    }

    public function refuse(Command $command, object $input): ?Outcome
    {
        $kind = self::kindOf($command);
        if ($kind === null) {
            return Outcome::failure("$command->name says no kind (read, tunnel, write or exec), so it is not run")
                ->exitingWith(ExitCode::REFUSED);
        }
        $allowed = $this->allowed();
        if (!is_array($allowed)) {
            return $allowed;
        }
        if (!in_array($kind, $allowed, true)) {
            return Outcome::failure(sprintf(
                '%s is %s %s command, and ACKROYD_ALLOW allows only %s',
                $command->name,
                $kind === Kind::Exec ? 'an' : 'a',
                $kind->value,
                $allowed === [] ? 'nothing' : implode(
                    ', ',
                    array_map(static fn (Kind $k): string => $k->value, $allowed),
                ),
            ))->exitingWith(ExitCode::REFUSED);
        }

        return null;
    }

    #[NoThrow]
    private static function kindOf(Command $command): ?Kind
    {
        foreach ($command->tags as $tag) {
            if ($tag instanceof Kind) {
                return $tag;
            }
        }

        return null;
    }

    /** @return list<Kind>|Outcome the kinds allowed, or the refusal of a name that is not a kind */
    private function allowed(): array|Outcome
    {
        if ($this->allow === null || trim($this->allow) === '') {
            return Kind::cases();
        }
        $allowed = [];
        foreach (explode(',', $this->allow) as $name) {
            $name = strtolower(trim($name));
            if ($name === '') {
                continue;
            }
            $kind = Kind::tryFrom($name);
            if ($kind === null) {
                return Outcome::failure(
                    "ACKROYD_ALLOW names \"$name\", which is not a kind (read, tunnel, write, exec)",
                )->exitingWith(ExitCode::REFUSED);
            }
            $allowed[] = $kind;
        }

        return $allowed;
    }
}
