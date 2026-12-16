<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Db\Query;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * Layers 1 and 2: the statement run on the environment over SSH by QueryScript, on the replica
 * when there is one (the primary with `--primary`), in a read-only transaction; the rows it read,
 * kept in memory only.
 */
final readonly class RunReadOnly
{
    /** Seconds the SSH connection may take beyond the statement's own limit. */
    public const int MARGIN = 60;

    #[NoThrow]
    public function __construct(private MagentoCloud $cloud, private QueryScript $script)
    {
    }

    public function __invoke(LimitedQuery $query): Rows|NoDatabase|StatementFailed|CloudCallFailed|ToolMissing
    {
        $input = $query->query->input;
        $ran = $this->cloud->runOn(
            new Target($input->project, $input->environment),
            $this->script->command($query->sql, $input->primary),
            $query->query->seconds + self::MARGIN,
        );

        return is_string($ran) ? $this->script->read($query, $ran) : $ran;
    }
}
