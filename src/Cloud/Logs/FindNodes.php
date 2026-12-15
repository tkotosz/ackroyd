<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Logs;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The nodes to read: every instance of the environment (`ssh --all --pipe`), or the one given. */
final readonly class FindNodes
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(LogRequest $request): LogNodes|CloudCallFailed|ToolMissing
    {
        $instances = $this->magentoCloud->instances($request->target);

        return is_array($instances) ? new LogNodes($request, $instances) : $instances;
    }
}
