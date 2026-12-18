<?php

declare(strict_types=1);

namespace Ackroyd\Tests\EndToEnd;

use Ackroyd\Core\ExitCode;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Safe\Exceptions\SafeExceptionInterface;
use Symfony\Component\Process\Process;

use function Safe\chmod;
use function Safe\copy;
use function Safe\fclose;
use function Safe\file_put_contents;
use function Safe\fileinode;
use function Safe\fileperms;
use function Safe\fsockopen;
use function Safe\hash_file;
use function Safe\json_encode;
use function Safe\preg_match;
use function Safe\preg_replace;
use function Safe\shell_exec;
use function Safe\stream_socket_get_name;
use function Safe\stream_socket_server;

/**
 * The phar, built with Box from this checkout and run from a folder of its own, as a user runs it;
 * and replacing itself with a release served over HTTP. Needs Box: `box` on the PATH, or BOX
 * naming it (a `box.phar` is run with `phar.readonly=0`). CI's "Phar" job runs it.
 */
#[Group('phar')]
final class PharTest extends TestCase
{
    private static string $built;
    private string $installed;
    private Tool $tool;

    public static function setUpBeforeClass(): void
    {
        $root = dirname(__DIR__, 2);
        $box = getenv('BOX') ?: self::boxOnThePath();
        if ($box === '') {
            self::markTestSkipped(
                'No Box: put box on the PATH, or name it with BOX (https://github.com/box-project/box)',
            );
        }
        $command = str_ends_with($box, '.phar') ? [PHP_BINARY, '-d', 'phar.readonly=0', $box] : [$box];
        $build = new Process([...$command, 'compile', '--no-interaction', '--working-dir', $root], $root, timeout: 300);
        $build->run();
        if (!$build->isSuccessful() || !is_file("$root/build/ackroyd.phar")) {
            throw new RuntimeException("Box failed:\n" . $build->getOutput() . $build->getErrorOutput());
        }
        self::$built = "$root/build/ackroyd.phar";
    }

    protected function setUp(): void
    {
        $bin = Folders::make('bin');
        $this->installed = "$bin/ackroyd.phar";
        copy(self::$built, $this->installed);
        chmod($this->installed, 0o755);
        $this->tool = new Tool([PHP_BINARY, $this->installed], Folders::make('cwd'), Folders::make('home'));
    }

    protected function tearDown(): void
    {
        Folders::remove(dirname($this->installed));
        Folders::remove($this->tool->folder);
        Folders::remove($this->tool->home);
    }

    public function testItSaysItsVersion(): void
    {
        $ran = $this->tool->run(['--version', '--no-ansi']);

        self::assertSame(0, $ran->code, $ran->errors);
        self::assertMatchesRegularExpression('/^Ackroyd [0-9a-f]{7,}|^Ackroyd \d+\.\d+\.\d+/', trim($ran->output));
    }

    public function testListShowsEveryCommandWithItsKind(): void
    {
        Journeys::listShowsEveryCommandWithItsKind($this->tool);
    }

    public function testTheGuideAppearsOnlyInGeneralTextHelpAndLists(): void
    {
        Journeys::theGuideAppearsOnlyInGeneralTextHelpAndLists($this->tool);
    }

    public function testACommandCanBeInspectedWithoutRunningIt(): void
    {
        Journeys::aCommandCanBeInspectedWithoutRunningIt($this->tool);
    }

    public function testAKindNotAllowedIsRefused(): void
    {
        Journeys::aKindNotAllowedIsRefused($this->tool);
    }

    public function testAProxyIsOpenedListedAndClosed(): void
    {
        Journeys::aProxyIsOpenedListedAndClosed($this->tool);
    }

    public function testACommandRunsThroughAProxy(): void
    {
        Journeys::aCommandRunsThroughAProxy($this->tool);
    }

    public function testAFailureHasItsOwnExitCode(): void
    {
        Journeys::aFailureHasItsOwnExitCode($this->tool);
    }

    public function testAStatementIsReadFromTheStandardInput(): void
    {
        Journeys::aStatementIsReadFromTheStandardInput($this->tool);
    }

    public function testProductionWithoutATerminalNeedsAllowProduction(): void
    {
        Journeys::productionWithoutATerminalNeedsAllowProduction($this->tool);
    }

    public function testItReplacesItselfWithARelease(): void
    {
        $version = preg_replace('/^Ackroyd /', '', trim($this->tool->run(['--version', '--no-ansi'])->output));
        $this->withRelease(self::$built, $version, function (array $environment) use ($version): void {
            $inode = fileinode($this->installed);

            $unforced = $this->tool->run(['self-update', '--no-ansi'], $environment);
            if (preg_match('/^\d+\.\d+\.\d+\z/', $version) === 1) {
                self::assertSame(0, $unforced->code, $unforced->errors);
                self::assertStringContainsString("Ackroyd $version is the latest", $unforced->output);
            } else {
                self::assertSame(ExitCode::UPDATE_FAILED, $unforced->code, $unforced->errors);
                self::assertStringContainsString("This is a development build ($version)", $unforced->errors);
            }
            clearstatcache();
            self::assertSame($inode, fileinode($this->installed), 'unchanged without --force');

            $ran = $this->tool->run(['self-update', '--force', '--no-ansi'], $environment);
            self::assertSame(0, $ran->code, $ran->errors);
            self::assertStringContainsString(
                "Updated Ackroyd from $version to $version ($this->installed).",
                $ran->output,
            );
            clearstatcache();
            self::assertNotSame($inode, fileinode($this->installed), 'renamed over, not written into');
            self::assertSame(0o755, fileperms($this->installed) & 0o777);
            self::assertFileEquals(self::$built, $this->installed);
            self::assertSame(['ackroyd.phar'], Folders::names(dirname($this->installed)));
            self::assertSame(0, $this->tool->run(['--version'])->code);
        });
    }

    /**
     * A release built differently from the phar running (here a tiny phar saying 9.9.9): the run
     * that replaced itself must not load anything from the new file, or it dies half-way.
     */
    public function testItEndsCleanlyAfterReplacingItselfWithAnotherBuild(): void
    {
        $other = Folders::make('other') . '/ackroyd.phar';
        $make = new Process([PHP_BINARY, '-d', 'phar.readonly=0', '-r', '$phar = new Phar($argv[1]);'
            . ' $phar->addFromString("other.txt", "another build");'
            . ' $phar->setStub("<?php echo \"Ackroyd 9.9.9\\n\"; __HALT_COMPILER();");', $other]);
        $make->mustRun();
        try {
            $this->withRelease($other, '9.9.9', function (array $environment) use ($other): void {
                $ran = $this->tool->run(['self-update', '--force', '--no-ansi'], $environment);
                self::assertSame(0, $ran->code, $ran->errors . $ran->output);
                self::assertSame('', $ran->errors);
                self::assertStringContainsString('to 9.9.9', $ran->output);
                clearstatcache();
                self::assertFileEquals($other, $this->installed);
            });
        } finally {
            Folders::remove(dirname($other));
        }
    }

    /**
     * Serves $phar as the latest release $version, with its checksum, while $test runs.
     *
     * @param callable(array{ACKROYD_RELEASES_URL: string}): void $test
     */
    private function withRelease(string $phar, string $version, callable $test): void
    {
        $served = Folders::make('release');
        $port = self::freePort();
        copy($phar, "$served/ackroyd.phar");
        file_put_contents(
            "$served/ackroyd.phar.sha256",
            hash_file('sha256', "$served/ackroyd.phar") . "  ackroyd.phar\n",
        );
        file_put_contents("$served/latest.json", json_encode([
            'tag_name' => $version,
            'assets' => [
                ['name' => 'ackroyd.phar', 'browser_download_url' => "http://127.0.0.1:$port/ackroyd.phar"],
                [
                    'name' => 'ackroyd.phar.sha256',
                    'browser_download_url' => "http://127.0.0.1:$port/ackroyd.phar.sha256",
                ],
            ],
        ]));
        $server = new Process([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', $served]);
        $server->start();
        try {
            self::waitFor($port);
            $test(['ACKROYD_RELEASES_URL' => "http://127.0.0.1:$port/latest.json"]);
        } finally {
            $server->stop(0);
            Folders::remove($served);
        }
    }

    private static function boxOnThePath(): string
    {
        try {
            return trim((string) shell_exec('command -v box 2>/dev/null'));
        } catch (SafeExceptionInterface) {
            return '';
        }
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    private static function waitFor(int $port): void
    {
        for ($try = 0; $try < 50; ++$try) {
            try {
                fclose(@fsockopen('127.0.0.1', $port));

                return;
            } catch (SafeExceptionInterface) {
                usleep(100_000);
            }
        }
        self::fail("The release server never listened on $port");
    }
}
