<?php

declare(strict_types=1);

namespace Ackroyd\Tests\EndToEnd;

use Ackroyd\Tests\Folders;
use Symfony\Component\Process\Process;
use Turnout\Testing\CommandLineResult;
use Turnout\Testing\CommandLines;

/**
 * Ackroyd run as a user runs it, in a folder of its own: the binary of the checkout, or a built
 * phar. Its home and the programs it runs are the test's (the fakes).
 */
final readonly class Tool
{
    /** @param non-empty-list<string> $binary the command running Ackroyd: `[php, bin/ackroyd]` */
    public function __construct(private array $binary, public string $folder, public string $home)
    {
    }

    /**
     * @param list<string> $arguments
     * @param array<string, string> $environment on top of the fakes and the home
     */
    public function run(array $arguments, array $environment = []): CommandLineResult
    {
        return CommandLines::process(
            [...$this->binary, ...$arguments],
            $this->folder,
            $this->environment($environment),
        );
    }

    /**
     * Run with what is given piped to its standard input.
     *
     * @param list<string> $arguments
     */
    public function piped(string $input, array $arguments): CommandLineResult
    {
        $process = new Process([...$this->binary, ...$arguments], $this->folder, $this->environment([]), $input, 60);
        $process->run();

        return new CommandLineResult((int) $process->getExitCode(), $process->getOutput(), $process->getErrorOutput());
    }

    /**
     * @param array<string, string> $environment
     * @return array<string, string>
     */
    private function environment(array $environment): array
    {
        return [
            'ACKROYD_HOME' => $this->home,
            'ACKROYD_MAGENTO_CLOUD' => Folders::fake('magento-cloud'),
            'ACKROYD_SSH' => Folders::fake('ssh'),
            'ACKROYD_ALLOW' => '',
            // the proxy is the fake ssh's: nothing listens, the check fails at once, nothing leaves
            'ACKROYD_IP_CHECK_URL' => 'http://ip.example/',
            // nothing listens there either: the tests never reach Fastly
            'ACKROYD_FASTLY_API' => 'http://127.0.0.1:9',
            'COLUMNS' => '240',
            ...$environment,
        ];
    }
}
