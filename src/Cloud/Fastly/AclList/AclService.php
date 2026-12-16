<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** The request, and the service's credentials. */
final readonly class AclService
{
    #[NoThrow]
    public function __construct(public AclRequest $request, public FastlyCredentials $credentials)
    {
    }
}
