<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Tunnel;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Tkotosz\NoThrow\NoThrow;

/** `cloud:tunnel:close [<id>] [--all]` */
final readonly class CloseTunnelInput
{
    #[NoThrow]
    public function __construct(
        #[Argument('The tunnel\'s id (cloud:tunnel:list shows it)')] public ?string $id = null,
        #[Option('Close every tunnel')] public bool $all = false,
    ) {
    }
}
