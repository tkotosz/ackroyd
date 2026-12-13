<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The command line, as the environment to go through. */
final readonly class ToTarget
{
    #[NoThrow]
    public function __invoke(OpenProxyInput $input): Target
    {
        return new Target($input->project, $input->environment, $input->instance);
    }
}
