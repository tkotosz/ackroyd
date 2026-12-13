<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:acl:remove <acl> <ip>`: an IP or a range removed. A skeleton: its steps are named,
 * none is ported yet.
 */
#[Command('cloud:fastly:acl:remove', 'Removes an IP or a range from an edge ACL', tags: [Kind::Write])]
final readonly class RemoveAclEntryCommand
{
    /** @return Pipeline<RemoveAclEntryInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(RemoveAclEntryInput::class, 'cloud:fastly:acl:remove command')
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(CheckProduction::class)
            ->pipe(RemoveEntry::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
