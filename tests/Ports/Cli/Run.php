<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\Aio;
use Ackroyd\Core\AdobeIo\ConsoleApi;
use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\EgressIp;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Core\Home;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Tunnels;
use Ackroyd\Tests\Folders;
use Ackroyd\Tests\TestContainer;
use Turnout\Pipeline\Answers;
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
     * @param Answers|null $answers the answers to its questions, as a terminal would give them
     */
    public static function command(
        string $command,
        object $input,
        string $home,
        array $services = [],
        ?Answers $answers = null,
    ): mixed {
        $pipelines = TestContainer::create([...self::fakes($home), ...$services])->get(Pipelines::class);

        // any command, by its class: what it gives is checked by the test
        // @phpstan-ignore argument.templateType, argument.templateType, argument.templateType
        return $pipelines->resolve($command)->run($input, null, $answers);
    }

    /** @return array<class-string, object> */
    public static function fakes(string $home): array
    {
        return [
            MagentoCloud::class => new MagentoCloud(Folders::fake('magento-cloud')),
            Tunnels::class => new Tunnels(Folders::fake('ssh'), new Home($home)),
            Home::class => new Home($home),
            // only the fake SOCKS proxy answers for it; through the fake ssh's, it fails at once
            EgressIp::class => new EgressIp('http://ip.example/', 2),
            // nothing listens there: a test reaches Fastly only through the fake one it names
            FastlyApi::class => new FastlyApi('http://127.0.0.1:9', 2),
            // the fake aio; Adobe's APIs, like Fastly's, only through the fake ones a test names
            Aio::class => new Aio(Folders::fake('aio')),
            ConsoleApi::class => new ConsoleApi(new AdobeApi(2), 'http://127.0.0.1:9/console'),
            MeshApi::class => new MeshApi(new AdobeApi(2), 'http://127.0.0.1:9/api-admin'),
        ];
    }
}
