<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** The entry asked for, and the service's credentials. */
final readonly class EntryService
{
    #[NoThrow]
    public function __construct(public EntryAsked $asked, public FastlyCredentials $credentials)
    {
    }
}
