<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Home;
use Ackroyd\Core\Target;
use Ackroyd\Core\Tunnel;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function Safe\file_put_contents;
use function Safe\fileperms;

/** ~/.ackroyd, the state of a tunnel. */
final class HomeTest extends TestCase
{
    public function testAckroydHomeComesFirst(): void
    {
        self::assertSame('/x/a', Home::of('/x/a/', '/home/ada')->path);
        self::assertSame('/home/ada/.ackroyd', Home::of(null, '/home/ada/')->path);
        self::assertSame('/home/ada/.ackroyd', Home::of('', '/home/ada')->path);
    }

    public function testWithoutAHomeThereIsNowhereToWrite(): void
    {
        $this->expectException(RuntimeException::class);
        Home::of(null, '');
    }

    public function testAFolderIsMadeOnceAndOnlyForTheUser(): void
    {
        $base = Folders::make('home');
        $home = new Home("$base/deep/.ackroyd");

        self::assertSame("$base/deep/.ackroyd/tunnels", $home->folder('tunnels'));
        self::assertSame("$base/deep/.ackroyd/tunnels", $home->folder('tunnels'));
        self::assertSame(0o700, fileperms("$base/deep/.ackroyd/tunnels") & 0o777);
        Folders::remove($base);
    }

    public function testAFolderThatCantBeMadeIsAnError(): void
    {
        $base = Folders::make('home');
        file_put_contents("$base/file", '');

        try {
            @new Home("$base/file")->folder('tunnels');
            self::fail('No exception');
        } catch (RuntimeException $failed) {
            self::assertStringStartsWith("Can't make $base/file/tunnels", $failed->getMessage());
        } finally {
            Folders::remove($base);
        }
    }

    public function testATunnelIsReadBackAsItWasKept(): void
    {
        $tunnel = new Tunnel('abcd1234', 'proxy', new Target('p', 'e', '1'), 'u@h', 1080, '2026-12-14T10:00:00Z');

        self::assertEquals($tunnel, Tunnel::fromArray($tunnel->toArray()));
        self::assertEquals(
            new Tunnel('abcd1234', 'proxy', new Target(), 'u@h', 1080, '2026-12-14T10:00:00Z'),
            Tunnel::fromArray(
                [
                    'id' => 'abcd1234',
                    'kind' => 'proxy',
                    'address' => 'u@h',
                    'localPort' => 1080,
                    'openedAt' => '2026-12-14T10:00:00Z',
                ],
            ),
        );
        self::assertNull(
            Tunnel::fromArray(
                ['id' => 'abcd1234', 'kind' => 'proxy', 'address' => 'u@h', 'localPort' => '1080', 'openedAt' => 'x'],
            ),
        );
        self::assertNull(
            Tunnel::fromArray(['kind' => 'proxy', 'address' => 'u@h', 'localPort' => 1080, 'openedAt' => 'x']),
        );
    }
}
