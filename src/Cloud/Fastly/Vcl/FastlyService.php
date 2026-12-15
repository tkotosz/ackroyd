<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** The request, and the service's credentials. */
final readonly class FastlyService
{
    #[NoThrow]
    public function __construct(public VclRequest $request, public FastlyCredentials $credentials)
    {
    }
}
