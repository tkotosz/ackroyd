<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Tkotosz\NoThrow\NoThrow;

/** The SSH certificate loaded (`magento-cloud ssh-cert:load`), so plain `ssh` can connect. */
final readonly class LoadSshCertificate
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(RabbitMq $rabbitMq): RabbitMq|CloudCallFailed|ToolMissing
    {
        return $this->magentoCloud->loadSshCertificate() ?? $rabbitMq;
    }
}
