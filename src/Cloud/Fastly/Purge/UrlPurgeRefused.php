<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/**
 * The URL purge was refused (HTTP 403): Fastly runs a URL purge through the service's own VCL,
 * which may refuse it; a surrogate key purge doesn't go through it.
 */
final readonly class UrlPurgeRefused implements DomainError
{
    #[NoThrow]
    public function __construct(public string $url, public string $said)
    {
    }
}
