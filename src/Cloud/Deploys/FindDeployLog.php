<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The deploy asked for (the environment's latest when no id is given): its properties
 * (`activity:get`) and its log (`activity:log`), as far as it has come.
 */
final readonly class FindDeployLog
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(
        ShowDeployLogInput $input,
    ): DeployLog|NoSuchDeploy|BadDeployOptions|CloudCallFailed|ToolMissing {
        $problems = [];
        if ($input->id !== '' && !ctype_alnum($input->id)) {
            $problems['id'] = 'a deploy\'s id, as cloud:deploys lists it: letters and digits';
        }
        if ($input->lines < 1) {
            $problems['lines'] = 'at least 1';
        }
        if ($problems !== []) {
            return new BadDeployOptions($problems);
        }
        $target = new Target($input->project, $input->environment);
        $asked = $input->id === '' ? null : $input->id;
        $properties = $this->magentoCloud->activity($target, $asked, Deploy::TYPES);
        if ($properties instanceof CloudCallFailed && self::notFound($properties)) {
            return new NoSuchDeploy($asked);
        }
        if (!is_array($properties)) {
            return $properties;
        }
        $id = $properties['id'] ?? '';
        $log = $this->magentoCloud->activityLog($target, $id);
        if (!is_string($log)) {
            return $log;
        }

        return new DeployLog($id, $properties, $log, $input->lines);
    }

    /** How `magento-cloud` says there is no such activity (an id), or none of the types (no id). */
    #[NoThrow]
    private static function notFound(CloudCallFailed $failed): bool
    {
        return str_contains($failed->said, 'Activity not found') || str_contains($failed->said, 'No activities found');
    }
}
