<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Tkotosz\NoThrow\NoThrow;

/** The SSH address of the environment, or of the instance given (`magento-cloud ssh --pipe`). */
final readonly class FindSshAddress
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(RabbitMq $rabbitMq): RabbitMqRoute|CloudCallFailed|ToolMissing
    {
        $address = $this->magentoCloud->sshAddress($rabbitMq->target);

        return is_string($address) ? new RabbitMqRoute($rabbitMq, $address) : $address;
    }
}
