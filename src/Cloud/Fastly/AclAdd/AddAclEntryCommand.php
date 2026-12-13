<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclAdd;

use Ackroyd\Answer\ReportNotPorted;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:acl:add <acl> <ip>`: an IP or a range added. It takes effect without a new VCL
 * version, but only if the VCL checks that ACL. A skeleton: its steps are named, none is ported
 * yet.
 */
#[Command('cloud:fastly:acl:add', 'Adds an IP or a range to an edge ACL', tags: [Kind::Write])]
final readonly class AddAclEntryCommand
{
    /** @return Pipeline<AddAclEntryInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(AddAclEntryInput::class, 'cloud:fastly:acl:add command')
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(CheckProduction::class)
            ->pipe(AddEntry::class)
            ->pipeError(ReportNotPorted::class)
            ->pipeError(SomethingBroke::class);
    }
}
