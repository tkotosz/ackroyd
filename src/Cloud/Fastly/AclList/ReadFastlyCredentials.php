<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\NoFastly;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Fastly\FastlyAccess;
use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/** The environment's Fastly service and token, read on it over SSH; in memory only. */
final readonly class ReadFastlyCredentials
{
    #[NoThrow]
    public function __construct(private FastlyAccess $fastly)
    {
    }

    public function __invoke(AclRequest $request): AclService|NoFastly|CloudCallFailed|ToolMissing
    {
        $credentials = $this->fastly->credentials($request->target);

        return $credentials instanceof FastlyCredentials ? new AclService($request, $credentials) : $credentials;
    }
}
