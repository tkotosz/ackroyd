<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * The `rabbitmq` relationship's host and login (`magento-cloud environment:relationships`), held
 * in memory for this run only.
 */
final readonly class FindRabbitMq
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(OpenRabbitMqInput $input): RabbitMq|NoRabbitMq|CloudCallFailed|ToolMissing
    {
        $target = new Target($input->project, $input->environment, $input->instance);
        $found = [];
        foreach (['host', 'username', 'password'] as $key) {
            $property = "rabbitmq.0.$key";
            $value = $this->magentoCloud->relationship($target, $property);
            if ($value === null || $value === '') {
                return new NoRabbitMq($target, $property);
            }
            if (!is_string($value)) {
                return $value;
            }
            $found[$key] = $value;
        }

        return new RabbitMq($input, $target, $found['host'], $found['username'], $found['password']);
    }
}
