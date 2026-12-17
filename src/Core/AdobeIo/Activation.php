<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Tkotosz\NoThrow\NoThrow;

/**
 * An activation: one run of an action. Its status as I/O Runtime (OpenWhisk) codes it: 0 success,
 * 1 an application error (the action said it failed), 2 a developer error (it crashed, timed out
 * or gave no valid answer), 3 an internal error of Runtime.
 */
final readonly class Activation
{
    public const array STATUSES = [0 => 'ok', 1 => 'application error', 2 => 'developer error', 3 => 'internal error'];

    /** @param string $action the action's path in its namespace: `package/action`, or `action` */
    #[NoThrow]
    public function __construct(
        public string $id,
        public string $action,
        public int $startMs,
        public ?int $durationMs,
        public int $statusCode,
    ) {
    }

    /** As the Runtime API lists it; null when it is none. */
    #[NoThrow]
    public static function from(mixed $listed): ?self
    {
        if (!is_array($listed) || !is_string($listed['activationId'] ?? null)) {
            return null;
        }
        $action = is_string($listed['name'] ?? null) ? $listed['name'] : '';
        foreach (is_array($listed['annotations'] ?? null) ? $listed['annotations'] : [] as $annotation) {
            $path = is_array($annotation) && ($annotation['key'] ?? null) === 'path'
                ? ($annotation['value'] ?? null)
                : null;
            if (is_string($path) && str_contains($path, '/')) {
                // `<namespace>/<package>/<action>`: the namespace is the workspace's
                $action = explode('/', $path, 2)[1];
            }
        }

        return new self(
            $listed['activationId'],
            $action,
            is_int($listed['start'] ?? null) ? $listed['start'] : 0,
            is_int($listed['duration'] ?? null) ? $listed['duration'] : null,
            is_int($listed['statusCode'] ?? null) ? $listed['statusCode'] : 0,
        );
    }

    #[NoThrow]
    public function failed(): bool
    {
        return $this->statusCode !== 0;
    }

    #[NoThrow]
    public function status(): string
    {
        return self::STATUSES[$this->statusCode] ?? "status $this->statusCode";
    }

    /** `2026-12-17 10:00:00`, UTC */
    #[NoThrow]
    public function time(): string
    {
        return gmdate('Y-m-d H:i:s', intdiv($this->startMs, 1000));
    }
}
