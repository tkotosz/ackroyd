<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Since;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The command line checked before anything is asked: each log is a name (`exception`),
 * `platform/<name>`, or a `.log` file under Magento's `var/log/` or the platform's `/var/log/`,
 * nothing else (no `..`): a log, never `app/etc/env.php` or a token file; none is every Magento
 * log, but those are too many to follow. `--since` is a time or how long ago; `--level` a level;
 * `--lines` at least 1; `--count` not with `--follow`.
 */
final readonly class CheckLogOptions
{
    public const array LEVELS = ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'];
    public const string LOG_FORMS = 'a name (exception), platform/<name> (platform/access), or a .log file under '
        . 'var/log/ or /var/log/';
    public const string FOLLOW_NAMED = 'with the logs to follow named: every Magento log is too many '
        . '(cloud:logs:list shows them)';

    #[NoThrow]
    public function __construct(private Since $since)
    {
    }

    #[NoThrow]
    public function __invoke(ShowLogsInput $input): LogRequest|BadLogOptions
    {
        $problems = [];
        $logs = array_values(array_unique($input->logs));
        if ($logs === [] && $input->follow) {
            $problems['follow'] = self::FOLLOW_NAMED;
        }
        foreach ($logs as $log) {
            if (!self::isLog($log)) {
                $problems['log'] = self::LOG_FORMS;
            }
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
        if ($input->count && $input->follow) {
            $problems['count'] = 'not with --follow: counts are of what is there';
        }

        return $problems !== []
            ? new BadLogOptions($problems)
            : new LogRequest(
                new Target($input->project, $input->environment, $input->instance),
                $logs,
                $since,
                $level,
                $input->grep === '' ? null : $input->grep,
                $input->lines,
                $input->follow,
                $input->count,
            );
    }

    /** A log's name, `platform/<name>`, or a `.log` file under `var/log/` or `/var/log/`. */
    #[NoThrow]
    public static function isLog(string $log): bool
    {
        $name = '[A-Za-z0-9_-][A-Za-z0-9._-]*';
        $path = "(?:$name/)*$name\\.log";

        return !str_contains($log, '..')
            // the pattern is this class's own: it compiles, so false (no answer) can't come
            // @phpstan-ignore theCodingMachineSafe.function
            && preg_match("#^(?:$name|platform/$name|var/log/$path|/var/log/$path)$#", $log) === 1;
    }
}
