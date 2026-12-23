<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Deploys;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The environment's latest deploys (`activity:list` of Deploy::TYPES), only failed ones with `--failed`. */
final readonly class FindDeploys
{
    public const int MOST = 100;

    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(ListDeploysInput $input): Deploys|BadDeployOptions|CloudCallFailed|ToolMissing
    {
        if ($input->limit < 1 || $input->limit > self::MOST) {
            return new BadDeployOptions(['limit' => 'from 1 to ' . self::MOST]);
        }
        $activities = $this->magentoCloud->activities(
            new Target($input->project, $input->environment),
            Deploy::TYPES,
            $input->limit,
            $input->failed ? 'failure' : null,
        );
        if (!is_array($activities)) {
            return $activities;
        }

        return new Deploys(array_map(Deploy::of(...), $activities), $input->limit, $input->failed);
    }
}
