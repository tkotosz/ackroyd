<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** A program Ackroyd runs is not there: `magento-cloud` or `ssh`, as named or found on the PATH. */
final readonly class ToolMissing implements DomainError
{
    /**
     * @param string $tool what it is (`magento-cloud`)
     * @param string $binary what was run (the name or the path)
     * @param string $setting the variable naming another (`ACKROYD_MAGENTO_CLOUD`)
     */
    #[NoThrow]
    public function __construct(public string $tool, public string $binary, public string $setting)
    {
    }
}
