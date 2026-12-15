<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\ProxyRun;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\Error\TunnelFailed;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Ackroyd\Core\Tunnel;
use Ackroyd\Core\Tunnels;
use RuntimeException;
use Tkotosz\NoThrow\NoThrow;

/**
 * A proxy of this run's own (`ssh -D`, the SSH certificate loaded first), never one already open:
 * the run closes it when the command ends. Kept as a tunnel meanwhile, so `cloud:tunnel:list`
 * shows it.
 */
final readonly class OpenRunProxy
{
    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud, private Tunnels $tunnels)
    {
    }

    /** @throws RuntimeException when the tunnel can't be kept in ~/.ackroyd */
    public function __invoke(RunThroughProxyInput $input): RunProxy|CloudCallFailed|ToolMissing|TunnelFailed
    {
        $target = new Target($input->project, $input->environment, $input->instance);
        $loaded = $this->magentoCloud->loadSshCertificate();
        if ($loaded !== null) {
            return $loaded;
        }
        $address = $this->magentoCloud->sshAddress($target);
        if (!is_string($address)) {
            return $address;
        }
        $tunnel = $this->tunnels->openProxy($target, $address, $input->port);

        return $tunnel instanceof Tunnel ? new RunProxy($input, $tunnel) : $tunnel;
    }
}
