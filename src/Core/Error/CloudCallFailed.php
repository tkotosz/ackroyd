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
     * @param string $said its message (`CloudErrorOutput`: without its usage and the commands it advises)
     * @param CloudProblem $problem why, when it is a reason Ackroyd answers in its own words
     */
    #[NoThrow]
    public function __construct(
        public string $call,
        public int $exitCode,
        public string $said,
        public CloudProblem $problem = CloudProblem::Other,
    ) {
    }
}
