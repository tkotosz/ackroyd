<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\inet_pton;

/** An entry of an ACL: an address, or a range of them (`subnet`: the bits that must be the same). */
final readonly class AclEntry
{
    #[NoThrow]
    public function __construct(
        public string $id,
        public string $ip,
        public ?int $subnet,
        public bool $negated,
        public string $comment,
        public ?string $created,
        public ?string $updated,
    ) {
    }

    /** The entry as Fastly gives it (`negated` as "0" or "1", `subnet` a number or null); null when it is not one. */
    #[NoThrow]
    public static function from(mixed $entry): ?self
    {
        if (!is_array($entry) || !is_string($entry['id'] ?? null) || !is_string($entry['ip'] ?? null)) {
            return null;
        }
        $subnet = filter_var($entry['subnet'] ?? null, FILTER_VALIDATE_INT);

        return new self(
            $entry['id'],
            $entry['ip'],
            $subnet === false ? null : $subnet,
            filter_var($entry['negated'] ?? null, FILTER_VALIDATE_INT) === 1,
            is_string($entry['comment'] ?? null) ? trim($entry['comment']) : '',
            is_string($entry['created_at'] ?? null) ? $entry['created_at'] : null,
            is_string($entry['updated_at'] ?? null) ? $entry['updated_at'] : null,
        );
    }

    /** `192.0.2.0/24`, or the address alone */
    #[NoThrow]
    public function range(): string
    {
        return $this->subnet === null ? $this->ip : "$this->ip/$this->subnet";
    }

    /** Whether the address is this entry's, or in its range; an address of the other family never is. */
    public function holds(string $address): bool
    {
        $own = self::bytes($this->ip);
        $asked = self::bytes($address);
        if ($own === null || $asked === null || strlen($own) !== strlen($asked)) {
            return false;
        }
        $bits = max(0, min(strlen($own) * 8, $this->subnet ?? strlen($own) * 8));
        $whole = intdiv($bits, 8);
        if (substr($own, 0, $whole) !== substr($asked, 0, $whole)) {
            return false;
        }
        $mask = (0xFF00 >> ($bits % 8)) & 0xFF;

        return $whole === strlen($own) || (ord($own[$whole]) & $mask) === (ord($asked[$whole]) & $mask);
    }

    private static function bytes(string $ip): ?string
    {
        try {
            return inet_pton($ip);
        } catch (SafeExceptionInterface) {
            return null;
        }
    }
}
