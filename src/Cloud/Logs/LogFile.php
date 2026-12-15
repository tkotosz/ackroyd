<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Tkotosz\NoThrow\NoThrow;

/**
 * One log file a node has: the log it belongs to, named as `cloud:logs` takes it (`exception`,
 * `var/log/payment/converge.log`, `platform/access`), whether it is a rotated one (`.1`, `.2.gz`),
 * its size and when it last changed.
 */
final readonly class LogFile
{
    #[NoThrow]
    public function __construct(
        public string $node,
        public string $log,
        public bool $rotated,
        public int $bytes,
        public int $modified,
    ) {
    }

    /**
     * A line of LogScript's `list`, read back; null for what is no log `cloud:logs` can read (a
     * name with a space, say).
     */
    #[NoThrow]
    public static function read(string $node, string $line): ?self
    {
        $fields = explode("\t", $line, 4);
        if (
            count($fields) !== 4
            // the pattern is this class's own: it compiles, so false (no answer) can't come
            // @phpstan-ignore theCodingMachineSafe.function
            || preg_match('/^(.+)\.log(\.[0-9]+(?:\.gz)?)?$/', $fields[3], $file) !== 1
        ) {
            return null;
        }
        $log = match (true) {
            $fields[0] === 'p' => "platform/$file[1]",
            str_contains($file[1], '/') => "var/log/$file[1].log",
            default => $file[1],
        };

        return CheckLogOptions::isLog($log)
            ? new self($node, $log, ($file[2] ?? '') !== '', (int) $fields[1], (int) $fields[2])
            : null;
    }
}
