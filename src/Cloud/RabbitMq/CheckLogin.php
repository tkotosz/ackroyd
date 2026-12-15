<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Tunnels;
use RuntimeException;
use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\file_get_contents;
use function Safe\json_decode;

/**
 * The login tried on the admin page's API (`/api/whoami`) through the tunnel. When it fails, a
 * tunnel this run opened is closed again: it would lead nowhere useful.
 */
final readonly class CheckLogin
{
    #[NoThrow]
    public function __construct(private Tunnels $tunnels, private float $timeout = 15.0)
    {
    }

    /** @throws RuntimeException when a tunnel can't be forgotten in ~/.ackroyd */
    public function __invoke(AdminPage $page): LoggedIn|LoginFailed
    {
        $answer = $this->whoami($page);
        if (is_array($answer)) {
            return new LoggedIn($page, $answer);
        }
        if ($page->reused) {
            return new LoginFailed($page->url(), $answer, false);
        }
        $this->tunnels->close($page->tunnel->id);

        return new LoginFailed($page->url(), $answer, true);
    }

    /** @return list<string>|string the user's tags, or why there are none */
    private function whoami(AdminPage $page): array|string
    {
        $login = base64_encode("{$page->rabbitMq->username}:{$page->rabbitMq->password}");
        $context = stream_context_create(['http' => [
            'header' => "Authorization: Basic $login\r\nAccept: application/json\r\n",
            'timeout' => $this->timeout,
            'ignore_errors' => true,
        ]]);
        try {
            // @: PHP's warning would be printed too; the failure says it
            $body = @file_get_contents($page->url() . 'api/whoami', context: $context);
        } catch (SafeExceptionInterface $failed) {
            return "did not answer through the tunnel: {$failed->getMessage()}";
        }
        $status = http_get_last_response_headers()[0] ?? '';
        if ((explode(' ', $status)[1] ?? '') !== '200') {
            return 'did not take the login: ' . ($status === '' ? 'no HTTP answer' : $status);
        }
        try {
            $whoami = json_decode($body, true);
        } catch (SafeExceptionInterface) {
            return 'answered something other than RabbitMQ\'s API';
        }
        $tags = is_array($whoami) ? ($whoami['tags'] ?? null) : null;
        if (is_string($tags)) {
            $tags = $tags === '' ? [] : explode(',', $tags);
        }
        if (!is_array($tags)) {
            return 'answered something other than RabbitMQ\'s API';
        }

        return array_values(array_map(static fn (mixed $tag): string => is_scalar($tag) ? (string) $tag : '', $tags));
    }
}
