<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Proxy;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** The environment's SSH address (`magento-cloud ssh --pipe`). */
final readonly class FindSshAddress
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function __invoke(Target $target): SshAddress|CloudCallFailed|ToolMissing
    {
        $address = $this->magentoCloud->sshAddress($target);

        return is_string($address) ? new SshAddress($target, $address) : $address;
    }
}
