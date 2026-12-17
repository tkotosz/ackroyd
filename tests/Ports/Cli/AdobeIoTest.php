<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Ports\Cli;

use Ackroyd\Answer\ReportAdobeCallFailed;
use Ackroyd\Answer\ReportNotLoggedIn;
use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\AdobeLogin;
use Ackroyd\Core\AdobeIo\AdobeWorkspace;
use Ackroyd\Core\AdobeIo\Aio;
use Ackroyd\Core\AdobeIo\ConsoleItem;
use Ackroyd\Core\AdobeIo\Mesh;
use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\AdobeIo\MeshLogFile;
use Ackroyd\Core\AdobeIo\RecentRequest;
use Ackroyd\Core\AdobeIo\Selection;
use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NoMesh;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Tests\FakeServer;
use Ackroyd\Tests\Folders;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AdobeIoTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['FAKE_AIO'], $_ENV['FAKE_AIO_SELECTION']);
    }

    public function testSelectionAcceptsIntegerIdsAndIgnoresBlankIds(): void
    {
        $_ENV['FAKE_AIO_SELECTION'] = 'numeric';
        $aio = new Aio(Folders::fake('aio'));
        self::assertEquals(new Selection('123'), $aio->selection());
        $_ENV['FAKE_AIO_SELECTION'] = 'none';
        self::assertEquals(new Selection(), $aio->selection());
    }

    public function testLoginFailuresKeepOnlyTheLastFiveLinesAndTheConfigName(): void
    {
        $aio = new Aio(Folders::fake('aio'));
        $_ENV['FAKE_AIO'] = 'failure';
        self::assertEquals(
            new AioFailed('config get ims.contexts.cli', 2, "second\nthird\nfourth\nfifth\nlast"),
            $aio->login(),
        );
        $_ENV['FAKE_AIO'] = 'denied';
        self::assertInstanceOf(ToolMissing::class, $aio->login());
        $_ENV['FAKE_AIO'] = 'garbled';
        self::assertEquals(
            new AioFailed('config get ims.contexts.cli', 0, 'it did not print a JSON object'),
            $aio->login(),
        );
    }

    public function testMissingTokensAndRefreshFailures(): void
    {
        $aio = new Aio(Folders::fake('aio'));
        foreach (['missing', 'empty'] as $login) {
            $_ENV['FAKE_AIO'] = $login;
            self::assertInstanceOf(NotLoggedIn::class, $aio->login());
        }
        foreach (['emptyRefresh', 'invalidRefresh'] as $login) {
            $_ENV['FAKE_AIO'] = $login;
            self::assertEquals(new AioFailed('login --bare', 0, 'it did not print a token'), $aio->login());
        }
        $_ENV['FAKE_AIO'] = 'silent';
        $failure = $aio->login();
        self::assertInstanceOf(NotLoggedIn::class, $failure);
        self::assertSame(
            'aio could not refresh its login.',
            (new ReportNotLoggedIn())($failure)->messages[0]->lines[0],
        );
    }

    public function testDownloadDiagnosticsOmitTheQueryAndLimitTheBody(): void
    {
        $server = FakeServer::php('adobe/router.php');
        try {
            $api = new AdobeApi();
            $url = "http://127.0.0.1:$server->port";
            self::assertSame('GET /', AdobeApi::named($url));
            self::assertEquals(
                new AdobeCallFailed('GET /long', 500, str_repeat('x', 200), AdobeCallFailed::PRESIGNED),
                $api->download("$url/long?signature=private"),
            );
            $failure = $api->get(new AdobeLogin('fake'), "$url/forbidden");
            self::assertInstanceOf(AdobeCallFailed::class, $failure);
            self::assertSame('Denied', $failure->said);
            self::assertStringContainsString(
                'developer',
                (new ReportAdobeCallFailed())($failure)->messages[0]->lines[2],
            );
        } finally {
            $server->stop();
        }
    }

    public function testMeshLookupAndPartialLists(): void
    {
        $server = FakeServer::php('adobe/router.php');
        try {
            $api = new MeshApi(new AdobeApi(), "http://127.0.0.1:$server->port/api-admin");
            $login = new AdobeLogin('made-up-token');
            $org = new ConsoleItem('111111', 'Org', code: 'ABC123@AdobeOrg');
            $project = new ConsoleItem('1001', 'AppBuilder');
            $workspace = new AdobeWorkspace($org, $project, new ConsoleItem('2002', 'internal', 'Stage'));
            self::assertEquals(new Mesh($workspace, 'mesh-stage'), $api->mesh($login, $workspace));
            foreach (['2002', '2006'] as $id) {
                $empty = new AdobeWorkspace($org, $project, new ConsoleItem($id, 'Empty'));
                self::assertInstanceOf(NoMesh::class, $api->mesh($login, $empty));
            }
            $production = new AdobeWorkspace($org, $project, new ConsoleItem('2001', 'Production'));
            $mesh = $api->mesh($login, $production);
            self::assertInstanceOf(Mesh::class, $mesh);
            self::assertEquals([
                new RecentRequest('partial', 0, null, ''),
                new RecentRequest('full', 123, 201, ''),
            ], $api->recent($login, $mesh));
            self::assertEquals([
                new MeshLogFile('', 'one', 0),
                new MeshLogFile('file', 'two', 45),
            ], $api->logFiles($login, $mesh, new DateTimeImmutable('-1 hour'), new DateTimeImmutable()));
        } finally {
            $server->stop();
        }
    }
}
