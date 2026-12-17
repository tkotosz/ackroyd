<?php

declare(strict_types=1);

namespace Ackroyd\Core\Error;

use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\DomainError;

/** One of Adobe's APIs (the Developer Console's, API Mesh's) failed: the login refused, no answer, … */
final readonly class AdobeCallFailed implements DomainError
{
    /** sent with `aio`'s login (the Developer Console's and API Mesh's APIs) */
    public const string LOGIN = 'login';

    /** a presigned URL, which carries its own signature (a log file) */
    public const string PRESIGNED = 'presigned';

    /** sent with a workspace's Runtime login (I/O Runtime's API) */
    public const string RUNTIME = 'runtime';

    /**
     * @param string $call what was asked (`GET /console/organizations`), never with a token or a signature
     * @param int $status the HTTP status (0: no answer)
     * @param string $said the API's message, or why there was no answer
     * @param self::LOGIN|self::PRESIGNED|self::RUNTIME $sentWith what it was asked with
     */
    #[NoThrow]
    public function __construct(
        public string $call,
        public int $status,
        public string $said,
        public string $sentWith = self::LOGIN,
    ) {
    }
}
