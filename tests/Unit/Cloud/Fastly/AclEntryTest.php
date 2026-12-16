<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Cloud\Fastly;

use Ackroyd\Cloud\Fastly\AclList\AclEntry;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Whether an ACL entry holds an address: the address itself, or its range's leading bits. */
final class AclEntryTest extends TestCase
{
    /** @return iterable<string, array{string, ?int, string, bool}> */
    public static function addresses(): iterable
    {
        yield 'the address itself' => ['192.0.2.7', null, '192.0.2.7', true];
        yield 'another address' => ['192.0.2.7', null, '192.0.2.8', false];
        yield 'the first of a /21' => ['198.18.0.0', 21, '198.18.0.0', true];
        yield 'the last of a /21' => ['198.18.0.0', 21, '198.18.7.255', true];
        yield 'past a /21' => ['198.18.0.0', 21, '198.18.8.0', false];
        yield 'before a /21' => ['198.18.0.0', 21, '198.17.255.255', false];
        yield 'a /21 given by an address in it' => ['198.18.5.9', 21, '198.18.0.1', true];
        yield 'a /24, the last byte free' => ['192.0.2.0', 24, '192.0.2.255', true];
        yield 'a /24, the byte before differing' => ['192.0.2.0', 24, '192.0.3.0', false];
        yield 'a /31' => ['192.0.2.6', 31, '192.0.2.7', true];
        yield 'past a /31' => ['192.0.2.6', 31, '192.0.2.8', false];
        yield 'a /32' => ['192.0.2.7', 32, '192.0.2.7', true];
        yield 'a subnet past the address\'s bits: the address alone' => ['192.0.2.7', 40, '192.0.2.6', false];
        yield 'a /0: every address of its family' => ['192.0.2.7', 0, '10.0.0.1', true];
        yield 'a subnet under 0: as /0' => ['192.0.2.7', -1, '10.0.0.1', true];
        yield 'an IPv6 range' => ['2001:db8::', 32, '2001:db8:ffff::1', true];
        yield 'past an IPv6 range' => ['2001:db8::', 32, '2001:db9::', false];
        yield 'an IPv6 address written otherwise' => ['2001:db8::1', null, '2001:0DB8:0:0:0:0:0:1', true];
        yield 'a /0 never holds the other family' => ['0.0.0.0', 0, '::1', false];
        yield 'an entry that is no address' => ['example.com', null, '192.0.2.7', false];
        yield 'an address that is none' => ['192.0.2.7', null, '192.0.2.7/32', false];
    }

    #[DataProvider('addresses')]
    public function testAnEntryHoldsTheAddressesOfItsRange(string $ip, ?int $subnet, string $address, bool $holds): void
    {
        self::assertSame($holds, new AclEntry('e1', $ip, $subnet, false, '', null, null)->holds($address));
    }

    public function testAnEntryIsReadAsFastlyGivesIt(): void
    {
        self::assertEquals(
            new AclEntry('e1', '192.0.2.0', 24, true, 'a comment', '2026-12-01T10:00:00Z', null),
            AclEntry::from([
                'id' => 'e1', 'ip' => '192.0.2.0', 'subnet' => '24', 'negated' => '1', 'comment' => ' a comment ',
                'created_at' => '2026-12-01T10:00:00Z', 'updated_at' => null,
            ]),
        );
        self::assertEquals(
            new AclEntry('e2', '192.0.2.7', null, false, '', null, null),
            AclEntry::from(['id' => 'e2', 'ip' => '192.0.2.7', 'subnet' => null, 'negated' => '0']),
        );
        self::assertTrue(AclEntry::from(['id' => 'e3', 'ip' => '192.0.2.7', 'negated' => 1])?->negated);
        self::assertNull(AclEntry::from(['id' => 'e4', 'subnet' => 24]));
        self::assertNull(AclEntry::from(['ip' => '192.0.2.7']));
        self::assertNull(AclEntry::from('192.0.2.7'));
    }
}
