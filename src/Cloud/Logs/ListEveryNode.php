<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * Every node (or the one given) asked at once which log files it has (LogScript's `list`): under
 * Magento's `var/log`, and in the platform's log folder. A node that fails fails the run.
 */
final readonly class ListEveryNode
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud, private LogScript $script)
    {
    }

    public function __invoke(ListLogsInput $input): LogFiles|CloudCallFailed|ToolMissing
    {
        $nodes = $this->magentoCloud->instances(new Target($input->project, $input->environment, $input->instance));
        if (!is_array($nodes)) {
            return $nodes;
        }
        $files = [];
        foreach ($this->magentoCloud->runOnEach($nodes, $this->script->list()) as $at => $printed) {
            if (!is_string($printed)) {
                return $printed;
            }
            foreach (explode("\n", $printed) as $line) {
                $file = LogFile::read($nodes[$at]->instance ?? '1', $line);
                if ($file !== null) {
                    $files[] = $file;
                }
            }
        }

        return new LogFiles($files, count($nodes));
    }
}
