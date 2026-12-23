<?php

declare(strict_types=1);

namespace Ackroyd;

use Ackroyd\AppBuilder\Logs\ShowActivationsCommand;
use Ackroyd\Cloud\Db\Query\QueryCommand;
use Ackroyd\Cloud\Deploys\ListDeploysCommand;
use Ackroyd\Cloud\Deploys\ShowDeployLogCommand;
use Ackroyd\Cloud\Fastly\AclAdd\AddAclEntryCommand;
use Ackroyd\Cloud\Fastly\AclList\ListAclCommand;
use Ackroyd\Cloud\Fastly\AclRemove\RemoveAclEntryCommand;
use Ackroyd\Cloud\Fastly\Purge\PurgeFastlyCommand;
use Ackroyd\Cloud\Fastly\Vcl\ShowVclCommand;
use Ackroyd\Cloud\Fastly\Versions\ListVersionsCommand;
use Ackroyd\Cloud\Logs\ListLogsCommand;
use Ackroyd\Cloud\Logs\ShowLogsCommand;
use Ackroyd\Cloud\Logs\ShowReportCommand;
use Ackroyd\Cloud\Proxy\OpenProxyCommand;
use Ackroyd\Cloud\ProxyRun\RunThroughProxyCommand;
use Ackroyd\Cloud\RabbitMq\OpenRabbitMqCommand;
use Ackroyd\Cloud\Tunnel\CloseTunnelCommand;
use Ackroyd\Cloud\Tunnel\ListTunnelsCommand;
use Ackroyd\Mesh\Logs\ShowMeshLogsCommand;
use Ackroyd\Mesh\Recent\ShowRecentCommand;
use Ackroyd\Mesh\Request\ShowRequestCommand;
use Ackroyd\SelfUpdate\SelfUpdateCommand;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Commands;

/** Every command, listed by hand: COMMANDS.md says what each was checked against. */
final readonly class Cli implements Commands
{
    #[NoThrow]
    public function commands(): array
    {
        return [
            OpenProxyCommand::class,
            RunThroughProxyCommand::class,
            OpenRabbitMqCommand::class,
            ListTunnelsCommand::class,
            CloseTunnelCommand::class,
            ShowVclCommand::class,
            ListVersionsCommand::class,
            PurgeFastlyCommand::class,
            ListAclCommand::class,
            AddAclEntryCommand::class,
            RemoveAclEntryCommand::class,
            QueryCommand::class,
            ShowLogsCommand::class,
            ListLogsCommand::class,
            ShowReportCommand::class,
            ListDeploysCommand::class,
            ShowDeployLogCommand::class,
            ShowMeshLogsCommand::class,
            ShowRequestCommand::class,
            ShowRecentCommand::class,
            ShowActivationsCommand::class,
            SelfUpdateCommand::class,
        ];
    }
}
