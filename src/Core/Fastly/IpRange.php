<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Tkotosz\NoThrow\NoThrow;

use function Safe\inet_ntop;
use function Safe\inet_pton;

/**
 * An IP address or range as an ACL entry holds it: the address written the usual way
 * (`2001:db8::7`, not `2001:0db8:0:0::7`) and the subnet, none for a single address (`/32` of
 * an IPv4 address, `/128` of an IPv6 one), as Fastly keeps them.
 */
final readonly class IpRange
{
    #[NoThrow]
    private function __construct(public string $ip, public ?int $subnet)
    {
    }

    /** `192.0.2.7`, `192.0.2.0/24`, `2001:db8::/32`; null when it is none of them. */
    public static function parse(string $text): ?self
    {
        $parts = explode('/', trim($text), 2);
        $bits = $parts[1] ?? null;
        $ip = self::canonical($parts[0]);
        if ($ip === null || ($bits !== null && !ctype_digit($bits))) {
            return null;
        }
        $longest = str_contains($ip, ':') ? 128 : 32;
        $subnet = $bits === null ? null : (int) $bits;
        if ($subnet !== null && $subnet > $longest) {
            return null;
        }

        return new self($ip, $subnet === $longest ? null : $subnet);
    }

    /** Whether an entry holds exactly this address or range (not one inside it, nor around it). */
    public function is(AclEntry $entry): bool
    {
        $same = self::parse($entry->range());

        return $same !== null && $same->ip === $this->ip && $same->subnet === $this->subnet;
    }

    /** `192.0.2.0/24`, or the address alone */
    #[NoThrow]
    public function range(): string
    {
        return $this->subnet === null ? $this->ip : "$this->ip/$this->subnet";
    }

    private static function canonical(string $address): ?string
    {
        // an address FILTER_VALIDATE_IP takes, inet_pton takes too
        return filter_var($address, FILTER_VALIDATE_IP) === false ? null : inet_ntop(inet_pton($address));
    }
}
