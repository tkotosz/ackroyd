<?php

declare(strict_types=1);

namespace Ackroyd\AppBuilder\Logs;

use Ackroyd\Core\AdobeIo\RuntimeNamespace;
use Tkotosz\NoThrow\NoThrow;

/** What was asked, the workspace's Runtime namespace, and the action's path (null: every action). */
final readonly class ActivationsTarget
{
    #[NoThrow]
    public function __construct(
        public ActivationsAsked $asked,
        public RuntimeNamespace $namespace,
        public ?string $action = null,
    ) {
    }
}
