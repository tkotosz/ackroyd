<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Tkotosz\NoThrow\NoThrow;

/**
 * Every node read at once over `magento-cloud ssh`, each running the log's script (LogScript): the
 * file found and filtered there, so only the entries that match travel. A node that fails fails
 * the run; a `--grep` the nodes' awk can't compile is used wrongly; one without the file is said,
 * and the log is not there when no node has it.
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
            $log = NodeLog::read($nodes->nodes[$at]->instance ?? '1', $output);
            if ($log->badGrep) {
                return new BadLogOptions(['grep' => self::GREP]);
            }
            $logs[] = $log;
        }
        $found = array_filter($logs, static fn (NodeLog $log): bool => $log->missing === null);

        return $logs === [] || $found === []
            ? new NoSuchLog($nodes->request->log, $logs[0]->missing ?? $nodes->request->log)
            : new NodeLogs($nodes->request, $logs, $nodes->nodes);
    }
}
