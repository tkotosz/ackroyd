<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Tkotosz\NoThrow\NoThrow;
use ValueError;

/**
 * `--since`, as the time the logs are compared with (`YYYY-MM-DDTHH:MM:SS`, UTC, as Adobe Commerce
 * Cloud's servers keep their time): a time (`2026-12-14 08:00`, `2026-12-14T08:00:30`, a day) or
 * how long ago (`45s`, `90m`, `2h`, `1d`).
 */
final readonly class Since
{
    private const array AGO = ['s' => 'S', 'm' => 'M', 'h' => 'H', 'd' => 'D'];
    private const array FORMATS = ['!Y-m-d H:i:s', '!Y-m-d H:i', '!Y-m-d\TH:i:s', '!Y-m-d\TH:i', '!Y-m-d'];

    #[NoThrow]
    public function __construct(private ?DateTimeImmutable $now = null)
    {
    }

    /** @return string|null the time, or null when it is neither a time nor how long ago */
    #[NoThrow]
    public function parse(string $since): ?string
    {
        $utc = new DateTimeZone('UTC');
        $unit = substr($since, -1);
        $amount = substr($since, 0, -1);
        if (isset(self::AGO[$unit]) && ctype_digit($amount)) {
            $period = ($unit === 'd' ? 'P' : 'PT') . $amount . self::AGO[$unit];
            try {
                $now = $this->now ?? new DateTimeImmutable('now', $utc);

                return $now->setTimezone($utc)->sub(new DateInterval($period))->format('Y-m-d\TH:i:s');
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
                return $time->format('Y-m-d\TH:i:s');
            }
        }

        return null;
    }
}
