<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core;

use Ackroyd\Core\Fastly\AclEntry;
use Ackroyd\Core\Fastly\IpRange;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** An address or range read as Fastly keeps it, and matched to an entry only when it is exactly that one. */
final class IpRangeTest extends TestCase
{
    /** @return iterable<string, array{string, string|null}> */
    public static function ranges(): iterable
    {
        yield 'an address' => ['192.0.2.7', '192.0.2.7'];
        yield 'a range' => ['192.0.2.0/24', '192.0.2.0/24'];
        yield 'an address with /32' => ['192.0.2.7/32', '192.0.2.7'];
        yield 'the whole IPv4 space' => ['0.0.0.0/0', '0.0.0.0/0'];
        yield 'IPv6 written long' => [' 2001:0DB8:0000::0/32 ', '2001:db8::/32'];
        yield 'an IPv6 address with /128' => ['2001:db8::7/128', '2001:db8::7'];
        yield 'a subnet too long' => ['192.0.2.0/33', null];
        yield 'an IPv6 subnet too long' => ['2001:db8::/129', null];
        yield 'a subnet that is no number' => ['192.0.2.0/2x', null];
        yield 'an empty subnet' => ['192.0.2.0/', null];
        yield 'two subnets' => ['192.0.2.0/24/8', null];
        yield 'a name' => ['www.example.com', null];
        yield 'nothing' => ['', null];
    }

    #[DataProvider('ranges')]
    public function testItIsReadAsFastlyKeepsIt(string $text, ?string $range): void
    {
        self::assertSame($range, IpRange::parse($text)?->range());
    }

    /** @return iterable<string, array{string, string, int|null, bool}> */
    public static function entries(): iterable
    {
        yield 'the same address' => ['192.0.2.7', '192.0.2.7', null, true];
        yield 'an address held with /32' => ['192.0.2.7', '192.0.2.7', 32, true];
        yield 'the same range' => ['192.0.2.0/24', '192.0.2.0', 24, true];
        yield 'a range around the address' => ['192.0.2.7', '192.0.2.0', 24, false];
        yield 'an address inside the range' => ['192.0.2.0/24', '192.0.2.0', null, false];
        yield 'another range of the same start' => ['192.0.2.0/24', '192.0.2.0', 25, false];
        yield 'IPv6 written otherwise' => ['2001:db8::/32', '2001:0db8:0::', 32, true];
        yield 'an entry that is no address' => ['192.0.2.7', 'nonsense', null, false];
    }

    #[DataProvider('entries')]
    public function testOnlyExactlyThatEntryIsIt(string $asked, string $ip, ?int $subnet, bool $is): void
    {
        $range = IpRange::parse($asked);

        self::assertNotNull($range);
        self::assertSame($is, $range->is(new AclEntry('e1', $ip, $subnet, false, '', null, null)));
    }
}
