<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclRemove;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportFastlyFailed;
use Ackroyd\Answer\ReportNoFastly;
use Ackroyd\Answer\ReportNoSuchAcl;
use Ackroyd\Answer\ReportProductionNotConfirmed;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:acl:remove <acl> <ip>`: the entry of exactly that IP or range removed from an
 * edge ACL of the active version, live at once. A production environment is confirmed first (or
 * `--allow-production`).
 */
#[Command('cloud:fastly:acl:remove', 'Removes an IP or a range from an edge ACL', tags: [Kind::Write])]
final readonly class RemoveAclEntryCommand
{
    /** @return Pipeline<RemoveAclEntryInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(RemoveAclEntryInput::class, 'cloud:fastly:acl:remove command')
            ->pipe(CheckEntry::class)
            ->pipe(CheckProduction::class)
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(RemoveEntry::class)
            ->pipeError(ReportBadAclEntry::class)
            ->pipeError(ReportProductionNotConfirmed::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportNoSuchAcl::class)
            ->pipeError(ReportNoSuchEntry::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
