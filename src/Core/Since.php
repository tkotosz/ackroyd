<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Tkotosz\NoThrow\NoThrow;
use ValueError;

/**
 * `--since` (and `--until`), in UTC, as Adobe Commerce Cloud's servers and Adobe's log APIs keep
 * their time: a time (`2026-12-14 08:00`, `2026-12-14T08:00:30`, a day) or how long ago (`45s`,
 * `90m`, `2h`, `1d`).
 */
final readonly class Since
{
    private const array AGO = ['s' => 'S', 'm' => 'M', 'h' => 'H', 'd' => 'D'];
    private const array FORMATS = ['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d\TH:i:s', '!Y-m-d\TH:i', '!Y-m-d'];

    #[NoThrow]
    public function __construct(private ?DateTimeImmutable $now = null)
    {
    }

    /** @return string|null the time as the logs write it (`YYYY-MM-DDTHH:MM:SS`), or null when it is neither */
    #[NoThrow]
    public function parse(string $since): ?string
    {
        return $this->time($since)?->format('Y-m-d\TH:i:s');
    }

    /** @return DateTimeImmutable|null the time, in UTC, or null when it is neither a time nor how long ago */
    #[NoThrow]
    public function time(string $since): ?DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');
        $unit = substr($since, -1);
        $amount = substr($since, 0, -1);
        if (isset(self::AGO[$unit]) && ctype_digit($amount)) {
            $period = ($unit === 'd' ? 'P' : 'PT') . $amount . self::AGO[$unit];
            try {
                return $this->now()->sub(new DateInterval($period));
            } catch (Exception) {
                return null;
            }
        }
        foreach (self::FORMATS as $format) {
            try {
                $time = DateTimeImmutable::createFromFormat($format, $since, $utc);
            } catch (ValueError) {
                return null;
            }
            if ($time !== false && $time->format(substr($format, 1)) === $since) {
                return $time;
            }
        }

        return null;
    }

    /** The time it is now, in UTC (the one given, for a test). */
    #[NoThrow]
    public function now(): DateTimeImmutable
    {
        $utc = new DateTimeZone('UTC');

        return ($this->now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);
    }
}
