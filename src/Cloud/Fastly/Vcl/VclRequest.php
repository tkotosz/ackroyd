<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** What was asked, checked: the VCL (or one subroutine), the snippets, or a diff between two versions. */
final readonly class VclRequest
{
    #[NoThrow]
    public function __construct(
        public ShowVclInput $input,
        public Target $target,
        public ?int $diffFrom = null,
        public ?int $diffTo = null,
    ) {
    }
}
