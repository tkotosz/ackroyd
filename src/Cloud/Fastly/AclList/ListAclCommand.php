<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Answer\ReportCloudCallFailed;
use Ackroyd\Answer\ReportFastlyFailed;
use Ackroyd\Answer\ReportNoFastly;
use Ackroyd\Answer\ReportNoSuchAcl;
use Ackroyd\Answer\ReportToolMissing;
use Ackroyd\Core\Kind;
use Turnout\Console\Command;
use Turnout\Console\Outcome;
use Turnout\Console\SomethingBroke;
use Turnout\Pipeline\Pipeline;

/**
 * `cloud:fastly:acl:list [<acl>]`: an edge ACL's entries on the active version, as a table;
 * without `<acl>`, every ACL and how many entries it has; `--ip <address>` finds the entries
 * holding an address (in a range too) and says which ACLs match it. The credentials are read on
 * the environment, held in memory for the run.
 */
#[Command(
    'cloud:fastly:acl:list',
    'Lists the Fastly service\'s edge ACLs, one ACL\'s entries, or the entries holding an IP',
    tags: [Kind::Read],
)]
final readonly class ListAclCommand
{
    /** @return Pipeline<ListAclInput, Outcome, never> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(ListAclInput::class, 'cloud:fastly:acl:list command')
            ->pipe(CheckAclOptions::class)
            ->pipe(ReadFastlyCredentials::class)
            ->pipe(FindAcl::class)
            ->pipe(ReadEntries::class)
            ->pipe(ShowAclEntries::class)
            ->pipeError(ReportBadAclOptions::class)
            ->pipeError(ReportNoFastly::class)
            ->pipeError(ReportFastlyFailed::class)
            ->pipeError(ReportNoSuchAcl::class)
            ->pipeError(ReportToolMissing::class)
            ->pipeError(ReportCloudCallFailed::class)
            ->pipeError(SomethingBroke::class);
    }
}
