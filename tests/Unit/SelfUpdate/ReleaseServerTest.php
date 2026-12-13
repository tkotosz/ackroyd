<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\SelfUpdate;

use Ackroyd\SelfUpdate\Release;
use Ackroyd\SelfUpdate\Releases;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use Safe\Exceptions\SafeExceptionInterface;
use Symfony\Component\Process\Process;

use function Safe\fclose;
use function Safe\file_put_contents;
use function Safe\fsockopen;
use function Safe\json_encode;
use function Safe\stream_socket_get_name;
use function Safe\stream_socket_server;

/** The releases read over HTTP, as GitHub serves them: a User-Agent sent, a redirect followed. */
final class ReleaseServerTest extends TestCase
{
    private string $folder;
    private Process $server;
    private int $port;

    protected function setUp(): void
    {
        $this->folder = Folders::make('server');
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->port = (int) substr($name, (int) strrpos($name, ':') + 1);
        $this->server = new Process(
            [PHP_BINARY, '-S', "127.0.0.1:$this->port", dirname(__DIR__, 2) . '/Fake/releases/router.php'],
            env: ['RELEASE_FOLDER' => $this->folder],
        );
        $this->server->start();
        for ($try = 0; $try < 50; ++$try) {
            try {
                fclose(@fsockopen('127.0.0.1', $this->port));
                break;
            } catch (SafeExceptionInterface) {
                usleep(100_000);
            }
        }
    }

    protected function tearDown(): void
    {
        $this->server->stop(0);
        Folders::remove($this->folder);
    }

    public function testTheLatestReleaseIsReadAndItsPharDownloadedThroughARedirect(): void
    {
        $base = "http://127.0.0.1:$this->port";
        file_put_contents("$this->folder/ackroyd.phar", 'the phar');
        file_put_contents("$this->folder/latest.json", json_encode([
            'tag_name' => 'v2.0.0',
            'assets' => [
                ['name' => 'ackroyd.phar', 'browser_download_url' => "$base/download/ackroyd.phar"],
                ['name' => 'ackroyd.phar.sha256', 'browser_download_url' => "$base/files/ackroyd.phar.sha256"],
            ],
        ]));
        $releases = new Releases("$base/latest.json");

        $release = $releases->latest();

        self::assertEquals(
            new Release('2.0.0', "$base/download/ackroyd.phar", "$base/files/ackroyd.phar.sha256"),
            $release,
        );
        self::assertInstanceOf(Release::class, $release);
        self::assertNull($releases->download($release->pharUrl, "$this->folder/copy"));
        self::assertStringEqualsFile("$this->folder/copy", 'the phar');
    }
}
