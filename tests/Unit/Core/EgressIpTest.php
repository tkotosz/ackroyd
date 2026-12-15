<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\EgressIp;
use Ackroyd\Core\EgressUnknown;
use Ackroyd\Tests\FakeServer;
use PHPUnit\Framework\TestCase;

/** The egress IP, asked through a SOCKS proxy: the fake one, which answers for the page. */
final class EgressIpTest extends TestCase
{
    private const string URL = 'http://ip.example/';

    public function testTheIpIsWhatThePageSaysThroughTheProxy(): void
    {
        $proxy = FakeServer::socks5();

        self::assertSame('203.0.113.7', new EgressIp(self::URL)->through($proxy->port));
        $proxy->stop();
    }

    public function testAnAnswerThatIsNoIpIsUnknown(): void
    {
        $proxy = FakeServer::socks5('<html>Rate limited</html>');

        self::assertEquals(
            new EgressUnknown(self::URL, 'HTTP 200, not an IP'),
            new EgressIp(self::URL)->through($proxy->port),
        );
        $proxy->stop();
    }

    public function testNoProxyIsUnknownWithTheReason(): void
    {
        $unknown = new EgressIp(self::URL, timeout: 2)->through(FakeServer::freePort());

        self::assertInstanceOf(EgressUnknown::class, $unknown);
        self::assertSame(self::URL, $unknown->url);
        self::assertNotSame('', $unknown->reason);
    }
}
