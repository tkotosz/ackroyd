<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

/**
 * The official `magento-cloud` command line, run for what Ackroyd borrows from it: its login, an
 * environment's SSH address, its SSH certificate. Run without a shell, its arguments as a list;
 * the binary found on the PATH, or named by `ACKROYD_MAGENTO_CLOUD` (the tests name a fake).
 */
final readonly class MagentoCloud
{
    public const string SETTING = 'ACKROYD_MAGENTO_CLOUD';

    #[NoThrow]
    public function __construct(private string $binary, private float $timeout = 120.0)
    {
    }

    /** Makes sure the SSH certificate is loaded (`ssh-cert:load`), as `magento-cloud ssh` would. */
    public function loadSshCertificate(): null|CloudCallFailed|ToolMissing
    {
        $ran = $this->run(['ssh-cert:load', '--no-interaction']);

        return is_string($ran) ? null : $ran;
    }

    /** An environment's (or one instance's) SSH address, `user@host` (`ssh --pipe`). */
    public function sshAddress(Target $target): string|CloudCallFailed|ToolMissing
    {
        $ran = $this->run(['ssh', '--pipe', ...$target->options()]);
        if (!is_string($ran)) {
            return $ran;
        }
        $address = trim($ran);
        if ($address === '' || str_contains($address, "\n")) {
            return new CloudCallFailed('ssh --pipe', 0, "expected one SSH address, got: $address");
        }

        return $address;
    }

    /**
     * What a command printed, run on the environment (or one instance) over `magento-cloud ssh`.
     * The command is the remote shell's; its output may hold a credential: kept in memory only.
     */
    public function runOn(Target $target, string $command): string|CloudCallFailed|ToolMissing
    {
        return $this->run(['ssh', '--no-interaction', ...$target->options(), '--', $command]);
    }

    /**
     * An environment's type, as the API says it: `production`, `staging` or `development`
     * (`environment:info type`). It is the environment's, not an instance's: the instance is left out.
     */
    public function environmentType(Target $target): string|CloudCallFailed|ToolMissing
    {
        $environment = new Target($target->project, $target->environment);
        $ran = $this->run(['environment:info', 'type', '--no-interaction', ...$environment->options()]);

        return is_string($ran) ? trim($ran) : $ran;
    }

    /**
     * One property of an environment's relationships (`environment:relationships --property
     * rabbitmq.0.host`), as it printed it; null when the environment has no such property. It may
     * be a credential: kept in memory only. Relationships are the environment's, not an
     * instance's: the target's instance is left out.
     */
    public function relationship(Target $target, string $property): string|null|CloudCallFailed|ToolMissing
    {
        $environment = new Target($target->project, $target->environment);
        $ran = $this->run(
            ['environment:relationships', '--property', $property, '--no-interaction', ...$environment->options()],
        );
        if ($ran instanceof CloudCallFailed && str_contains($ran->said, "Property not found: $property")) {
            return null;
        }

        return is_string($ran) ? rtrim($ran, "\r\n") : $ran;
    }

    /**
     * @param list<string> $arguments
     * @return string|CloudCallFailed|ToolMissing what it printed on its output, or why it failed
     */
    private function run(array $arguments): string|CloudCallFailed|ToolMissing
    {
        $process = new Process([$this->binary, ...$arguments], timeout: $this->timeout);
        try {
            $process->run();
        } catch (ExceptionInterface $failed) {
            return new CloudCallFailed(implode(' ', $arguments), -1, $failed->getMessage());
        }
        $code = (int) $process->getExitCode();
        if ($code === 127 || $code === 126) {
            return new ToolMissing('magento-cloud', $this->binary, self::SETTING);
        }
        if ($code !== 0) {
            return new CloudCallFailed(
                implode(' ', array_slice($arguments, 0, 2)),
                $code,
                self::lastLines($process->getErrorOutput()),
            );
        }

        return $process->getOutput();
    }

    #[NoThrow]
    private static function lastLines(string $text): string
    {
        $lines = array_values(array_filter(
            array_map(trim(...), explode("\n", $text)),
            static fn (string $line): bool => $line !== '',
        ));

        return implode("\n", array_slice($lines, -5));
    }
}
