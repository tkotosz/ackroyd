<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** What was asked, checked, and the environment it is asked of. */
final readonly class AclRequest
{
    #[NoThrow]
    public function __construct(public ListAclInput $input, public Target $target)
    {
    }
}
