<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Tkotosz\NoThrow\NoThrow;

/** The service, the version to read (0 for a diff), and a diff's two versions, resolved. */
final readonly class VclVersion
{
    #[NoThrow]
    public function __construct(
        public FastlyService $service,
        public int $number,
        public bool $active,
        public ?int $diffFrom = null,
        public ?int $diffTo = null,
    ) {
    }
}
