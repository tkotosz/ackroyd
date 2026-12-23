<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use DateTimeImmutable;
use DateTimeZone;
use Tkotosz\NoThrow\NoThrow;
use ValueError;

/**
 * One deploy: an activity that builds or deploys the environment (TYPES), as `activity:list`
 * gives it: its times (UTC, `YYYY-MM-DD HH:MM`), what it was, how it ended (or its state while it
 * hasn't), how long the build and the deploy took (seconds, null when it had none), and what
 * `magento-cloud` says it was (who pushed, which variable changed).
 */
final readonly class Deploy
{
    /** The activities that build or deploy an environment: a variable changed redeploys it too. */
    public const array TYPES = [
        'environment.push',
        'environment.redeploy',
        'environment.merge',
        'environment.synchronize',
        'environment.activate',
        'environment.branch',
        'environment.restore',
        'environment.variable.%',
    ];

    #[NoThrow]
    public function __construct(
        public string $id,
        public string $started,
        public string $finished,
        public string $type,
        public string $result,
        public ?float $build,
        public ?float $deploy,
        public string $description,
    ) {
    }

    /** @param array<string, string> $activity an activity's columns, as MagentoCloud::activities() names them */
    #[NoThrow]
    public static function of(array $activity): self
    {
        $state = $activity['state'] ?? '';

        return new self(
            $activity['id'] ?? '',
            self::time($activity['created'] ?? ''),
            self::time($activity['completed'] ?? ''),
            self::type($activity['type'] ?? ''),
            $state === 'complete' ? $activity['result'] ?? '' : $state,
            self::seconds($activity['time_build'] ?? ''),
            self::seconds($activity['time_deploy'] ?? ''),
            $activity['description'] ?? '',
        );
    }

    /**
     * A time as the API writes it (`2026-12-22T10:33:39+00:00`), in UTC: `2026-12-22 10:33`;
     * anything else as it is.
     */
    #[NoThrow]
    public static function time(string $time): string
    {
        try {
            $parsed = DateTimeImmutable::createFromFormat(DATE_ATOM, $time);
        } catch (ValueError) {
            return $time;
        }

        return $parsed === false ? $time : $parsed->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i');
    }

    /** An activity's type without the `environment.` every deploy's has: `push`, `variable.update`. */
    #[NoThrow]
    public static function type(string $type): string
    {
        return str_starts_with($type, 'environment.') ? substr($type, strlen('environment.')) : $type;
    }

    #[NoThrow]
    private static function seconds(string $seconds): ?float
    {
        return is_numeric($seconds) ? (float) $seconds : null;
    }
}
