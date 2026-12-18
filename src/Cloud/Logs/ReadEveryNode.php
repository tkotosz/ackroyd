<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Tkotosz\NoThrow\NoThrow;

/**
 * Every node read at once over `magento-cloud ssh`, each running the logs' script (LogScript):
 * the files found and filtered there, so only the entries that match travel. A node that fails
 * fails the run; a `--grep` the nodes' awk can't compile is used wrongly; a log a node lacks is
 * said, and it is not found when no node has any of the logs (or, for every Magento log, none).
 */
final readonly class ReadEveryNode
{
    public const string GREP = 'an extended regular expression, as awk takes it (e.g. error|fail, Order #[0-9]+)';

    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud, private LogScript $script)
    {
    }

    public function __invoke(LogNodes $nodes): NodeLogs|NoSuchLog|BadLogOptions|CloudCallFailed|ToolMissing
    {
        $printed = $this->magentoCloud->runOnEach($nodes->nodes, $this->script->read($nodes->request));
        $logs = [];
        foreach ($printed as $at => $output) {
            if (!is_string($output)) {
                return $output;
            }
            foreach (NodeLog::readAll($nodes->nodes[$at]->instance ?? '1', $output) as $log) {
                if ($log->badGrep) {
                    return new BadLogOptions(['grep' => self::GREP]);
                }
                $logs[] = $log;
            }
        }
        $found = array_filter($logs, static fn (NodeLog $log): bool => $log->missing === null);

        return $logs === [] || $found === []
            ? new NoSuchLog($nodes->request->logs, $logs[0]->missing ?? 'var/log')
            : new NodeLogs($nodes->request, $logs, $nodes->nodes);
    }
}
