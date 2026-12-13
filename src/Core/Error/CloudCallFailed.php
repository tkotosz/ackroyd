<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** `magento-cloud` ended with an error: not logged in, no such project or environment, … */
final readonly class CloudCallFailed implements DomainError
{
    /**
     * @param string $call what was asked (`ssh --pipe`)
     * @param int $exitCode its exit code
     * @param string $said its error output, as it said it (the last lines)
     */
    #[NoThrow]
    public function __construct(public string $call, public int $exitCode, public string $said)
    {
    }
}
