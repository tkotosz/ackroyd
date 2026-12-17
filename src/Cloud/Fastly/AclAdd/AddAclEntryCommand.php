<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclAdd;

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
 * `cloud:fastly:acl:add <acl> <ip>`: an IP or a range added to an edge ACL of the active version.
 * It takes effect at once, without a new VCL version, but only if the VCL checks that ACL. A
 * production environment is confirmed first (or `--allow-production`).
 */
#[Command('cloud:fastly:acl:add', 'Adds an IP or a range to an edge ACL', tags: [Kind::Write])]
final readonly class AddAclEntryCommand
{
    /** @return Pipeline<AddAclEntryInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(AddAclEntryInput::class, 'cloud:fastly:acl:add command')
            ->pipe(CheckEntry::class)
            ->pipe(CheckProduction::class)
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(AddEntry::class)
            ->pipeError(ReportBadAclEntry::class)
            ->pipeError(ReportProductionNotConfirmed::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportNoSuchAcl::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
