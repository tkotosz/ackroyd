<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use SensitiveParameter;
use Tkotosz\NoThrow\NoThrow;

/**
 * A workspace's I/O Runtime namespace, and its login (`user:key`, from the Developer Console):
 * held in memory for one run, never written or printed.
 */
final readonly class RuntimeNamespace
{
    #[NoThrow]
    public function __construct(
        public AdobeWorkspace $workspace,
        public string $name,
        #[SensitiveParameter]
        public string $login,
    ) {
    }

    /** `project Menu API (MenuApi), workspace Stage (namespace 1234-menuapi-stage)` */
    #[NoThrow]
    public function label(): string
    {
        return "{$this->workspace->label()} (namespace $this->name)";
    }
}
