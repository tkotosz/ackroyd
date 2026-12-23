<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\ToolMissing;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

/**
 * The official `magento-cloud` command line, run for what Ackroyd borrows from it: its login, an
 * environment's SSH address, its SSH certificate, its activities (deploys) and their logs. Run
 * without a shell, its arguments as a list; the binary found on the PATH, or named by
 * `ACKROYD_MAGENTO_CLOUD` (the tests name a fake).
 */
final readonly class MagentoCloud
{
    public const string SETTING = 'ACKROYD_MAGENTO_CLOUD';
    /** The columns `activities()` asks `activity:list` for, in this order. */
    public const array ACTIVITY_COLUMNS = [
        'id',
        'created',
        'completed',
        'type',
        'state',
        'result',
        'time_build',
        'time_deploy',
        'description',
    ];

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
     * A timeout (seconds) replaces the usual one, for a command that may take longer.
     */
    public function runOn(Target $target, string $command, ?float $timeout = null): string|CloudCallFailed|ToolMissing
    {
        return $this->run(['ssh', '--no-interaction', ...$target->options(), '--', $command], $timeout);
    }

    /**
     * A command started on an instance over `magento-cloud ssh`, to be read as it prints
     * (RemoteStream), with no time limit: it runs until stopped.
     */
    public function stream(Target $target, string $command): RemoteStream|CloudCallFailed
    {
        $setsid = new ExecutableFinder()->find('setsid');
        $arguments = ['ssh', '--no-interaction', ...$target->options(), '--', $command];
        $process = new Process(
            $setsid === null ? [$this->binary, ...$arguments] : [$setsid, $this->binary, ...$arguments],
            timeout: null,
        );
        try {
            $process->start();
        } catch (ExceptionInterface $failed) {
            return new CloudCallFailed(implode(' ', array_slice($arguments, 0, 2)), -1, $failed->getMessage());
        }

        return new RemoteStream($process, $setsid !== null);
    }

    /**
     * The same command run on several instances at once, each over its own `magento-cloud ssh`.
     *
     * @param list<Target> $targets
     * @return list<string|CloudCallFailed|ToolMissing> what each printed, in the targets' order
     */
    public function runOnEach(array $targets, string $command): array
    {
        $started = [];
        foreach ($targets as $target) {
            $arguments = ['ssh', '--no-interaction', ...$target->options(), '--', $command];
            $started[] = [$this->start($arguments), $arguments];
        }

        return array_map(
            fn (array $run): string|CloudCallFailed|ToolMissing
                => $run[0] instanceof Process ? $this->finish($run[0], $run[1]) : $run[0],
            $started,
        );
    }

    /**
     * Every instance of the environment (`ssh --all --pipe`): one target per node of a Pro
     * cluster (its instance set), or the target as it is when the environment has one node. With
     * an instance given, only that one.
     *
     * @return list<Target>|CloudCallFailed|ToolMissing
     */
    public function instances(Target $target): array|CloudCallFailed|ToolMissing
    {
        if ($target->instance !== null && $target->instance !== '') {
            return [$target];
        }
        $ran = $this->run(['ssh', '--all', '--pipe', '--no-interaction', ...$target->options()]);
        if (!is_string($ran)) {
            return $ran;
        }
        $instances = [];
        foreach (explode("\n", $ran) as $address) {
            $prefix = strstr($address, '.', true);
            if ($prefix !== false && ctype_digit($prefix)) {
                $instances[] = new Target($target->project, $target->environment, $prefix);
            }
        }

        return $instances === [] ? [$target] : $instances;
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
     * An environment's activities of the given types, the latest first (`activity:list`): each one
     * its columns, named as `activity:list` names them (ACTIVITY_COLUMNS); a value it wrapped over
     * lines joined again with spaces. Only those with that result (`success`, `failure`) when one
     * is given. None is an empty list, where `activity:list` fails saying "No activities found".
     * Activities are the environment's: the target's instance is left out.
     *
     * @param list<string> $types `environment.push`, or with a wildcard `environment.variable.%`
     * @return list<array<string, string>>|CloudCallFailed|ToolMissing
     */
    public function activities(
        Target $target,
        array $types,
        int $limit,
        ?string $result = null,
    ): array|CloudCallFailed|ToolMissing {
        $environment = new Target($target->project, $target->environment);
        $ran = $this->run([
            'activity:list',
            '--type',
            implode(',', $types),
            '--limit',
            "$limit",
            ...($result === null ? [] : ['--result', $result]),
            '--format',
            'csv',
            '--columns',
            implode(',', self::ACTIVITY_COLUMNS),
            '--no-header',
            '--no-interaction',
            ...$environment->options(),
        ]);
        if ($ran instanceof CloudCallFailed && str_contains($ran->said, 'No activities found')) {
            return [];
        }
        if (!is_string($ran)) {
            return $ran;
        }
        $activities = [];
        foreach (Csv::rows($ran) as $values) {
            if (count($values) === count(self::ACTIVITY_COLUMNS)) {
                $activities[] = array_combine(
                    self::ACTIVITY_COLUMNS,
                    array_map(static fn (string $value): string => str_replace("\n", ' ', $value), $values),
                );
            }
        }

        return $activities;
    }

    /**
     * One activity's properties (`activity:get <id>`), by name (`id`, `type`, `result`,
     * `parameters`, …), each as it printed it: a structured one (`parameters`, `timings`) as YAML
     * lines. Without an id, the environment's latest activity of the given types.
     *
     * @param list<string> $types `environment.push`, or with a wildcard `environment.variable.%`
     * @return array<string, string>|CloudCallFailed|ToolMissing
     */
    public function activity(Target $target, ?string $id, array $types = []): array|CloudCallFailed|ToolMissing
    {
        $environment = new Target($target->project, $target->environment);
        $ran = $this->run([
            'activity:get',
            ...($id === null ? ['--type', implode(',', $types)] : [$id]),
            '--format',
            'csv',
            '--no-header',
            '--no-interaction',
            ...$environment->options(),
        ]);
        if (!is_string($ran)) {
            return $ran;
        }
        $properties = [];
        foreach (Csv::rows($ran) as $values) {
            if (count($values) === 2) {
                $properties[$values[0]] = $values[1];
            }
        }

        return $properties;
    }

    /** One activity's log (`activity:log <id>`), as far as it has come: never waited for. */
    public function activityLog(Target $target, string $id): string|CloudCallFailed|ToolMissing
    {
        $environment = new Target($target->project, $target->environment);

        return $this->run(
            ['activity:log', $id, '--refresh', '0', '--no-interaction', ...$environment->options()],
        );
    }

    /**
     * @param list<string> $arguments
     * @return string|CloudCallFailed|ToolMissing what it printed on its output, or why it failed
     */
    private function run(array $arguments, ?float $timeout = null): string|CloudCallFailed|ToolMissing
    {
        $process = $this->start($arguments, $timeout);

        return $process instanceof Process ? $this->finish($process, $arguments) : $process;
    }

    /** @param list<string> $arguments */
    private function start(array $arguments, ?float $timeout = null): Process|CloudCallFailed
    {
        $process = new Process([$this->binary, ...$arguments], timeout: $timeout ?? $this->timeout);
        try {
            $process->start();
        } catch (ExceptionInterface $failed) {
            return new CloudCallFailed(implode(' ', $arguments), -1, $failed->getMessage());
        }

        return $process;
    }

    /** @param list<string> $arguments */
    private function finish(Process $process, array $arguments): string|CloudCallFailed|ToolMissing
    {
        try {
            $process->wait();
        } catch (ExceptionInterface $failed) {
            return new CloudCallFailed(implode(' ', $arguments), -1, $failed->getMessage());
        }
        $code = (int) $process->getExitCode();
        if ($code === 127 || $code === 126) {
            return new ToolMissing('magento-cloud', $this->binary, self::SETTING);
        }
        if ($code !== 0) {
            $errors = $process->getErrorOutput();

            return new CloudCallFailed(
                implode(' ', array_slice($arguments, 0, 2)),
                $code,
                CloudErrorOutput::message($errors),
                CloudErrorOutput::problem($errors),
            );
        }

        return $process->getOutput();
    }
}
