<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** What is purged, and the service's credentials. */
final readonly class PurgeService
{
    #[NoThrow]
    public function __construct(public PurgeAsked $asked, public FastlyCredentials $credentials)
    {
    }
}
