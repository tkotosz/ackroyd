<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Tkotosz\NoThrow\NoThrow;

use function Safe\preg_replace;

/**
 * An error a request's log holds (a `GraphQLError`, an unexpected response), said short: an HTML
 * error page by its title (`503 backend read error (HTML)`), a rate limit as such, else its first
 * line. When the page is Fastly's (Varnish's `Details: <node> <time> <xid>`), its node and XID,
 * to find the request in Fastly's logs.
 */
final readonly class MeshError
{
    private const int LONGEST = 140;

    #[NoThrow]
    public function __construct(
        public string $message,
        public ?string $fastlyNode = null,
        public ?string $fastlyXid = null,
    ) {
    }

    public static function from(string $text): self
    {
        $text = self::withoutColours($text);
        $node = null;
        $xid = null;
        // the patterns are this class's own: they compile, so false (no answer) can't come
        // @phpstan-ignore theCodingMachineSafe.function
        if (preg_match('/Details: (cache-\S+) \d+ (\d+)/', $text, $details) === 1) {
            [, $node, $xid] = $details;
        }
        // @phpstan-ignore theCodingMachineSafe.function
        if (preg_match('#<title>\s*([^<]*?)\s*</title>#i', $text, $title) === 1 && $title[1] !== '') {
            return new self("$title[1] (HTML)", $node, $xid);
        }
        if (str_contains($text, 'Request limit exceeded')) {
            return new self('429 Request limit exceeded', $node, $xid);
        }
        $at = strpos($text, 'GraphQLError: ');
        $message = $at === false ? $text : substr($text, $at + strlen('GraphQLError: '));
        $message = strtok(ltrim($message), "\n");
        // a message's own escaped line ends and quotes, as JSON wrote them into it
        $message = trim(preg_replace('/\s+/', ' ', str_replace(['\n', '\"'], [' ', '"'], (string) $message)));
        // cut at a character, not inside one (a message that is not UTF-8 is cut at a byte)
        // @phpstan-ignore theCodingMachineSafe.function
        $cut = preg_match('/^.{0,' . self::LONGEST . '}/su', $message, $first) === 1
            ? $first[0]
            : substr($message, 0, self::LONGEST);

        return new self(strlen($cut) < strlen($message) ? rtrim($cut) . '…' : $message, $node, $xid);
    }

    /** Whether a log line is an error this reads: a GraphQL error, or a source's unexpected response. */
    #[NoThrow]
    public static function isOne(string $text): bool
    {
        return str_contains($text, 'GraphQLError') || str_contains($text, 'Unexpected response');
    }

    /** The text without the terminal's colour codes (`\x1b[31m`) the mesh logs with. */
    public static function withoutColours(string $text): string
    {
        return preg_replace('/\x1b\[[0-9;]*m/', '', $text);
    }
}
