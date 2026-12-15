<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\NotPortedYet;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The command line checked before anything is asked: the log is a name, `platform/<name>` or a
 * path (letters, digits, `._-/`, no `..`); `--since` a time or how long ago; `--level` a level;
 * `--lines` at least 1. `--follow` is not ported yet.
 */
final readonly class CheckLogOptions
{
    public const array LEVELS = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];

    #[NoThrow]
    public function __construct(private Since $since)
    {
    }

    #[NoThrow]
    public function __invoke(ShowLogsInput $input): LogRequest|BadLogOptions|NotPortedYet
    {
        if ($input->follow) {
            return new NotPortedYet(FollowEntries::class);
        }
        $problems = [];
        if (
            $input->log === ''
            || strspn($input->log, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789._-/')
                !== strlen($input->log)
            || str_contains($input->log, '..')
        ) {
            $problems['log'] = 'a name (exception), platform/<name> (platform/access) or a path: letters, digits, '
                . '._-/ and no ..';
        }
        $since = $input->since === null ? null : $this->since->parse($input->since);
        if ($input->since !== null && $since === null) {
            $problems['since'] = 'a time, UTC (2026-12-14 08:00) or how long ago (90m, 2h, 1d)';
        }
        $level = $input->level === null ? null : strtolower($input->level);
        if ($level !== null && !in_array($level, self::LEVELS, true)) {
            $problems['level'] = implode(', ', self::LEVELS);
        }
        if ($input->lines < 1) {
            $problems['lines'] = 'at least 1';
        }

        return $problems !== []
            ? new BadLogOptions($problems)
            : new LogRequest(
                new Target($input->project, $input->environment, $input->instance),
                $input->log,
                $since,
                $level,
                $input->grep === '' ? null : $input->grep,
                $input->lines,
            );
    }
}
