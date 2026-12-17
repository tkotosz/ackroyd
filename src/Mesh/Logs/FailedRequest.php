<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\Mesh\MeshError;
use Ackroyd\Core\Mesh\SourceCall;
use Tkotosz\NoThrow\NoThrow;

/** A request that failed: what it was, its failed calls to the sources and its errors. */
final readonly class FailedRequest
{
    /**
     * @param list<SourceCall> $calls the failed ones only
     * @param list<MeshError> $errors
     */
    #[NoThrow]
    public function __construct(
        public string $rayId,
        public int $timeMs,
        public string $operation,
        public ?int $status,
        public array $calls,
        public array $errors,
    ) {
    }

    /** `2026-12-14 08:00:30`, UTC */
    #[NoThrow]
    public function time(): string
    {
        return gmdate('Y-m-d H:i:s', intdiv($this->timeMs, 1000));
    }
}
