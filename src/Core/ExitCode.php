<?php

declare(strict_types=1);

namespace Ackroyd\Core;

/**
 * Ackroyd's exit codes, so a script or an agent tells one failure from another without reading
 * the message. 0 (done), 1 (failed), 2 (used wrongly) and 130 (stopped with Ctrl+C) are Turnout's.
 */
final class ExitCode
{
    /**
     * `ACKROYD_ALLOW` leaves the command's kind out, or names a kind that doesn't exist; or a
     * production environment was not confirmed
     */
    public const int REFUSED = 3;

    /** the command, or one of its steps, is not ported yet (PORTING.md) */
    public const int NOT_PORTED = 4;

    /** a program Ackroyd runs (`magento-cloud`, `ssh`, `aio`) is not installed or not on the PATH */
    public const int TOOL_MISSING = 5;

    /** `magento-cloud` failed: not logged in, no such project or environment, … */
    public const int CLOUD_FAILED = 6;

    /** a tunnel could not be opened or closed, or what it leads to did not answer */
    public const int TUNNEL_FAILED = 7;

    /**
     * what was named (a tunnel, an organization, project or workspace) or needed (an environment's
     * RabbitMQ, a workspace's mesh) does not exist
     */
    public const int NOT_FOUND = 8;

    /** the database statement breaks a rule of `cloud:db:query` */
    public const int STATEMENT_REFUSED = 9;

    /** `self-update` could not update this phar */
    public const int UPDATE_FAILED = 10;

    /** Fastly's API failed: the token rejected, no such version, no answer */
    public const int FASTLY_FAILED = 11;

    /** `aio` or Adobe's APIs failed: not logged in, the login refused, no answer */
    public const int ADOBE_FAILED = 12;

    private function __construct()
    {
    }
}
