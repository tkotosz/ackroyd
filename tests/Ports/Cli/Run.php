<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Core\Home;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\Folders;
use Ackroyd\Tests\TestContainer;
use Turnout\Pipelines;

/**
 * A command's pipeline run on an input object, in Ackroyd's own container: its steps are the real
 * ones (Turnout makes a step named by class with the container), given collaborators that run the
 * fake magento-cloud and ssh, and keep their state in the test's folder.
 */
final class Run
{
    /**
     * @param class-string $command
     * @param array<class-string, object> $services more services replaced
     */
    public static function command(string $command, object $input, string $home, array $services = []): mixed
    {
        $pipelines = TestContainer::create([...self::fakes($home), ...$services])->get(Pipelines::class);

        // any command, by its class: what it gives is checked by the test
        // @phpstan-ignore argument.templateType, argument.templateType
        return $pipelines->run($command, $input);
    }

    /** @return array<class-string, object> */
    public static function fakes(string $home): array
    {
        return [
            MagentoCloud::class => new MagentoCloud(Folders::fake('magento-cloud')),
            Tunnels::class => new Tunnels(Folders::fake('ssh'), new Home($home)),
            Home::class => new Home($home),
        ];
    }
}
