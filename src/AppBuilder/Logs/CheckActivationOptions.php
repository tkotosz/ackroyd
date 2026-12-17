<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\Since;
use Safe\Exceptions\PcreException;
use Tkotosz\NoThrow\NoThrow;

use function Safe\preg_match;

/**
 * The command line checked before anything is asked: the times (UTC, or how long ago), `--until`
 * not before `--since`, the pattern compiling, the limit from 1 to 200.
 */
final readonly class CheckActivationOptions
{
    public const int MOST = 200;
    public const string TIME = 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)';

    #[NoThrow]
    public function __construct(private Since $since)
    {
    }

    public function __invoke(ShowActivationsInput $input): ActivationsAsked|BadActivationOptions
    {
        $problems = [];
        $since = $input->since === null ? null : $this->since->time($input->since);
        $until = $input->until === null ? null : $this->since->time($input->until);
        if ($input->since !== null && $since === null) {
            $problems['since'] = self::TIME;
        }
        if ($input->until !== null && $until === null) {
            $problems['until'] = self::TIME;
        }
        if ($since !== null && $until !== null && $until < $since) {
            $problems['until'] = 'not before --since';
        }
        if ($input->limit < 1 || $input->limit > self::MOST) {
            $problems['limit'] = 'from 1 to ' . self::MOST;
        }
        $pattern = $input->grep === null || $input->grep === ''
            ? null
            : '~' . str_replace('~', '\~', $input->grep) . '~i';
        if ($pattern !== null) {
            // PHP warns of a pattern that doesn't compile as well: it is said here
            set_error_handler(static fn (): bool => true);
            try {
                preg_match($pattern, '');
            } catch (PcreException) {
                $problems['grep'] = 'a regular expression (PCRE) that compiles';
            } finally {
                restore_error_handler();
            }
        }

        return $problems !== []
            ? new BadActivationOptions($problems)
            : new ActivationsAsked(
                $input,
                $since === null ? null : $since->getTimestamp() * 1000,
                $until === null ? null : $until->getTimestamp() * 1000 + 999,
                $pattern,
            );
    }
}
