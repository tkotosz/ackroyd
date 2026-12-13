<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The SSH certificate loaded (`magento-cloud ssh-cert:load`), so plain `ssh` can connect. */
final readonly class LoadSshCertificate
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(Target $target): Target|CloudCallFailed|ToolMissing
    {
        return $this->magentoCloud->loadSshCertificate() ?? $target;
    }
}
