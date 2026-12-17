<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\CloudProblem;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\RemoteStream;
use Ackroyd\Core\Target;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

use function Safe\chmod;
use function Safe\file_put_contents;

/** Running magento-cloud, against a fake of it. */
final class MagentoCloudTest extends TestCase
{
    public function testAnEnvironmentsSshAddress(): void
    {
        $address = new MagentoCloud(Folders::fake('magento-cloud'))->sshAddress(new Target('abc', 'staging'));

        self::assertSame('abcdefghijk12-staging-xyz1234--mymagento@ssh.example.magento.cloud', $address);
    }

    public function testAnInstancesSshAddress(): void
    {
        $address = new MagentoCloud(Folders::fake('magento-cloud'))->sshAddress(new Target('abc', 'production', '2'));

        self::assertSame('2.abcdefghijk12-production-xyz1234--mymagento@ssh.example.magento.cloud', $address);
    }

    public function testAFailureSaysWhatItSaid(): void
    {
        $failed = new MagentoCloud(Folders::fake('magento-cloud'))->sshAddress(new Target('missing', 'main'));

        self::assertEquals(
            new CloudCallFailed(
                'ssh --pipe',
                1,
                "Specified project not found: missing\nYour projects are:\nabcdefghijk12 - Made Up Shop",
                CloudProblem::ProjectNotFound,
            ),
            $failed,
        );
    }

    /** @return iterable<string, array{Target, string|null, CloudProblem, string}> */
    public static function failures(): iterable
    {
        yield 'not logged in' => [
            new Target('loggedout', 'main'),
            null,
            CloudProblem::NotLoggedIn,
            'Authentication is required.',
        ];
        yield 'no project, and the folder names none' => [
            new Target(),
            'none',
            CloudProblem::NoProject,
            "Could not determine the current project.\nSpecify it using --project, or go to a project directory.",
        ];
        yield 'no environment, and the folder names none' => [
            new Target('abc'),
            'none',
            CloudProblem::NoEnvironment,
            "No environment specified.\nSpecify one using --environment (-e), or go to a project directory.",
        ];
        yield 'no such environment' => [
            new Target('abc', 'gone'),
            null,
            CloudProblem::EnvironmentNotFound,
            'Specified environment not found: gone',
        ];
    }

    /** Why it failed, and its message without its usage and the commands it advises (`set-remote`). */
    #[DataProvider('failures')]
    public function testAFailureIsReadForWhyAndWhatItSaid(
        Target $target,
        ?string $folder,
        CloudProblem $problem,
        string $said,
    ): void {
        $_ENV['FAKE_CLOUD_FOLDER'] = $folder ?? '';
        $failed = new MagentoCloud(Folders::fake('magento-cloud'))->sshAddress($target);
        unset($_ENV['FAKE_CLOUD_FOLDER']);

        self::assertInstanceOf(CloudCallFailed::class, $failed);
        self::assertSame([$problem, $said], [$failed->problem, $failed->said]);
    }

    public function testTheCertificateIsLoaded(): void
    {
        self::assertNull(new MagentoCloud(Folders::fake('magento-cloud'))->loadSshCertificate());
    }

    public function testAStreamIsReadAsItPrintsAndSaysWhyItEnded(): void
    {
        $nodes = Folders::make('nodes');
        $_ENV['FAKE_NODES'] = $nodes;
        $stream = new MagentoCloud(Folders::fake('magento-cloud'))
            ->stream(new Target('abc', 'main'), 'echo printed; printf "a\nb\nc\nd\n" >&2; exit 3');
        self::assertInstanceOf(RemoteStream::class, $stream);
        for ($try = 0; $try < 100 && $stream->running(); ++$try) {
            usleep(50_000);
        }

        self::assertFalse($stream->running());
        self::assertSame("printed\n", $stream->read());
        self::assertSame('', $stream->read());
        self::assertSame('exit code 3: b c d', $stream->ended());
        unset($_ENV['FAKE_NODES']);
        Folders::remove($nodes);
    }

    public function testAStoppedStreamEndsWithAllItStarted(): void
    {
        $nodes = Folders::make('nodes');
        $_ENV['FAKE_NODES'] = $nodes;
        $marker = 'ckroyd-test-' . bin2hex(random_bytes(4));
        $stream = new MagentoCloud(Folders::fake('magento-cloud'))
            ->stream(new Target('abc', 'main'), "sh -c 'sleep 30; echo a$marker' & wait");
        self::assertInstanceOf(RemoteStream::class, $stream);
        usleep(300_000);

        $stream->stop();
        usleep(200_000);

        self::assertFalse($stream->running());
        $left = new Process(['pgrep', '-f', "a$marker"]);
        $left->run();
        self::assertSame('', $left->getOutput(), 'nothing it started is left running');
        unset($_ENV['FAKE_NODES']);
        Folders::remove($nodes);
    }

    public function testAnEnvironmentsTypeIsAskedWithoutTheInstance(): void
    {
        $magentoCloud = new MagentoCloud(Folders::fake('magento-cloud'));

        self::assertSame('production', $magentoCloud->environmentType(new Target('abc', 'production', '2')));
        self::assertSame('staging', $magentoCloud->environmentType(new Target('abc', 'staging2')));
        self::assertSame('development', $magentoCloud->environmentType(new Target('abc', 'integration')));
    }

    public function testARelationshipsPropertyIsReadForTheEnvironmentNotTheInstance(): void
    {
        $magentoCloud = new MagentoCloud(Folders::fake('magento-cloud'));

        self::assertSame('localhost', $magentoCloud->relationship(new Target('abc', 'main', '2'), 'rabbitmq.0.host'));
        self::assertNull($magentoCloud->relationship(new Target('norabbit', 'main'), 'rabbitmq.0.host'));
        self::assertEquals(
            new CloudCallFailed(
                'environment:relationships --property',
                1,
                "Specified project not found: missing\nYour projects are:\nabcdefghijk12 - Made Up Shop",
                CloudProblem::ProjectNotFound,
            ),
            $magentoCloud->relationship(new Target('missing', 'main'), 'rabbitmq.0.host'),
        );
    }

    public function testAMissingBinaryIsSaid(): void
    {
        self::assertEquals(
            new ToolMissing('magento-cloud', '/nowhere/magento-cloud', 'ACKROYD_MAGENTO_CLOUD'),
            new MagentoCloud('/nowhere/magento-cloud')->sshAddress(new Target()),
        );
        self::assertEquals(
            new ToolMissing('magento-cloud', '/nowhere/magento-cloud', 'ACKROYD_MAGENTO_CLOUD'),
            new MagentoCloud('/nowhere/magento-cloud')->loadSshCertificate(),
        );
    }

    public function testMoreThanOneLineIsNotAnAddress(): void
    {
        $script = Folders::make('mc') . '/magento-cloud';
        file_put_contents($script, "#!/bin/sh\necho one\necho two\n");
        chmod($script, 0o755);

        $failed = new MagentoCloud($script)->sshAddress(new Target());

        self::assertEquals(new CloudCallFailed('ssh --pipe', 0, "expected one SSH address, got: one\ntwo"), $failed);
        Folders::remove(dirname($script));
    }

    public function testATimeoutIsAFailure(): void
    {
        $script = Folders::make('mc') . '/magento-cloud';
        file_put_contents($script, "#!/bin/sh\nsleep 5\n");
        chmod($script, 0o755);

        $failed = new MagentoCloud($script, timeout: 0.2)->sshAddress(new Target());

        self::assertInstanceOf(CloudCallFailed::class, $failed);
        self::assertSame(-1, $failed->exitCode);
        Folders::remove(dirname($script));
    }

    public function testACommandsOwnTimeoutReplacesTheUsualOne(): void
    {
        $script = Folders::make('mc') . '/magento-cloud';
        file_put_contents($script, "#!/bin/sh\nsleep 5\n");
        chmod($script, 0o755);

        $failed = new MagentoCloud($script, timeout: 60)->runOn(new Target(), 'true', 0.2);

        self::assertInstanceOf(CloudCallFailed::class, $failed);
        self::assertSame(-1, $failed->exitCode);
        Folders::remove(dirname($script));
    }

    public function testTheOptionsLeaveOutWhatIsNotGiven(): void
    {
        self::assertSame([], new Target()->options());
        self::assertSame(['-p', 'abc'], new Target('abc', '')->options());
        self::assertSame(['-p', 'abc', '-e', 'main', '-I', '1'], new Target('abc', 'main', '1')->options());
    }
}
