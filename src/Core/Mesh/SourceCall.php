<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Tkotosz\NoThrow\NoThrow;

/**
 * A call the mesh made to one of its sources for a request (an `HTTP Details` entry of its log):
 * the source and the field it answered (`Commerce`, `Commerce_categoryList`), its status (null:
 * no answer), how long it took, and of its headers only two: `x-request-id` (the source's
 * request, to find in its own logs) and whether `x-platform-server` came back (no such header on
 * a 5xx: the origin never answered, the CDN did).
 */
final readonly class SourceCall
{
    #[NoThrow]
    public function __construct(
        public string $source,
        public string $field,
        public ?int $status,
        public ?int $milliseconds,
        public ?string $requestId,
        public ?string $platformServer,
    ) {
    }

    /** @param array<mixed> $details one entry of an `HTTP Details` list */
    #[NoThrow]
    public static function from(array $details): self
    {
        $request = is_array($details['request'] ?? null) ? $details['request'] : [];
        $response = is_array($details['response'] ?? null) ? $details['response'] : [];
        $path = is_array($details['path'] ?? null) ? $details['path'] : [];
        $milliseconds = is_int($details['responseTime'] ?? null) ? $details['responseTime'] : null;
        if ($milliseconds === null && is_int($request['timestamp'] ?? null) && is_int($response['timestamp'] ?? null)) {
            $milliseconds = $response['timestamp'] - $request['timestamp'];
        }

        return new self(
            is_string($details['sourceName'] ?? null) ? $details['sourceName'] : '',
            is_string($path['key'] ?? null) ? $path['key'] : '',
            is_int($response['status'] ?? null) ? $response['status'] : null,
            $milliseconds,
            self::header($request, 'x-request-id'),
            self::header($response, 'x-platform-server'),
        );
    }

    /** No answer, or a 4xx or 5xx. */
    #[NoThrow]
    public function failed(): bool
    {
        return $this->status === null || $this->status >= 400;
    }

    /** `Commerce.Commerce_categoryList` */
    #[NoThrow]
    public function name(): string
    {
        return $this->field === '' ? $this->source : "$this->source.$this->field";
    }

    /** @param array<mixed> $message */
    #[NoThrow]
    private static function header(array $message, string $name): ?string
    {
        foreach (is_array($message['headers'] ?? null) ? $message['headers'] : [] as $header => $value) {
            if (is_string($header) && strcasecmp($header, $name) === 0 && is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }
}
