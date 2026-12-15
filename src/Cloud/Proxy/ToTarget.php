<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The command line, as the proxy asked for. */
final readonly class ToTarget
{
    #[NoThrow]
    public function __invoke(OpenProxyInput $input): ProxyRequest
    {
        return new ProxyRequest(new Target($input->project, $input->environment, $input->instance), $input->port);
    }
}
