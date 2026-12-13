<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Tkotosz\NoThrow\NoThrow;

/**
 * Where a command goes: a project, its environment and one instance (a node of a Pro cluster).
 * Each is optional: `magento-cloud` takes the project and environment of the folder it runs in
 * when they are not given.
 */
final readonly class Target
{
    #[NoThrow]
    public function __construct(
        public ?string $project = null,
        public ?string $environment = null,
        public ?string $instance = null,
    ) {
    }

    /**
     * The options `magento-cloud` takes for it: `-p <project> -e <environment> [-I <instance>]`.
     *
     * @return list<string>
     */
    #[NoThrow]
    public function options(): array
    {
        $options = [];
        foreach (['-p' => $this->project, '-e' => $this->environment, '-I' => $this->instance] as $option => $value) {
            if ($value !== null && $value !== '') {
                $options[] = $option;
                $options[] = $value;
            }
        }

        return $options;
    }
}
