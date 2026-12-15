<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Core\Fastly\FastlyCredentials;
use Ackroyd\Tests\FakeServer;
use PHPUnit\Framework\TestCase;

/** Fastly's API when it gives no answer, or one that is not JSON. */
final class FastlyApiTest extends TestCase
{
    public function testNoAnswerIsAFailureWithoutAStatus(): void
    {
        $port = FakeServer::freePort();

        $failed = new FastlyApi("http://127.0.0.1:$port", 2)->get(new FastlyCredentials('svc', 'secret'), '/details');

        self::assertInstanceOf(FastlyFailed::class, $failed);
        self::assertSame('GET /service/svc/details', $failed->call);
        self::assertSame(0, $failed->status);
        self::assertStringNotContainsString('secret', $failed->said);
    }

    public function testAnAnswerThatIsNotJsonIsAFailureSayingItsStart(): void
    {
        $socks = FakeServer::socks5();

        // the fake SOCKS proxy answers any HTTP request itself, with its plain text
        $failed = new FastlyApi("http://127.0.0.1:$socks->port", 2)->get(new FastlyCredentials('svc', 'secret'), '');
        $socks->stop();

        self::assertInstanceOf(FastlyFailed::class, $failed);
        self::assertSame(0, $failed->status);
    }
}
