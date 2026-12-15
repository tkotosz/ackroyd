<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Versions;

use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** The command line, and the service's credentials. */
final readonly class VersionsRequest
{
    #[NoThrow]
    public function __construct(public ListVersionsInput $input, public FastlyCredentials $credentials)
    {
    }
}
