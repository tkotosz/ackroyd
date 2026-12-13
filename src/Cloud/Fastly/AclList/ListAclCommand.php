<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:acl:list <acl>`: an edge ACL's entries, as a table. A skeleton: its steps are
 * named, none is ported yet.
 */
#[Command('cloud:fastly:acl:list', 'Lists an edge ACL\'s entries', tags: [Kind::Read])]
final readonly class ListAclCommand
{
    /** @return Pipeline<ListAclInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListAclInput::class, 'cloud:fastly:acl:list command')
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(FindAcl::class)
            ->pipe(ShowAclEntries::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
