<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Ackroyd\Core\Error\FastlyFailed;
use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\curl_exec;
use function Safe\curl_getinfo;
use function Safe\curl_init;
use function Safe\json_decode;

/**
 * Fastly's API, read with a service's credentials: the token goes in the `Fastly-Key` header and
 * nowhere else (not in a failure's message). Only GET: a command that changes something adds its
 * own method here, and is a `write` command.
 */
final readonly class FastlyApi
{
    public const string URL = 'https://api.fastly.com';

    #[NoThrow]
    public function __construct(private string $url = self::URL, private int $timeout = 60)
    {
    }

    /**
     * @param string $path under the service: `/details`, `/version/12/generated_vcl`
     * @return array<mixed>|FastlyFailed the decoded answer
     */
    public function get(FastlyCredentials $credentials, string $path): array|FastlyFailed
    {
        $call = "GET /service/{$credentials->serviceId}$path";
        try {
            $curl = curl_init("$this->url/service/{$credentials->serviceId}$path");
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ["Fastly-Key: $credentials->token", 'Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $this->timeout,
            ]);
            $body = (string) curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } catch (SafeExceptionInterface $failed) {
            return new FastlyFailed($call, 0, $failed->getMessage());
        }
        try {
            $answer = json_decode($body, true);
        } catch (SafeExceptionInterface) {
            $answer = null;
        }
        if ($status === 200 && is_array($answer)) {
            return $answer;
        }
        $said = is_array($answer)
            ? trim(self::text($answer, 'msg') . ': ' . self::text($answer, 'detail'), ': ')
            : substr(trim($body), 0, 200);

        return new FastlyFailed($call, $status, $said);
    }

    /** @param array<mixed> $answer */
    #[NoThrow]
    private static function text(array $answer, string $key): string
    {
        return is_string($answer[$key] ?? null) ? $answer[$key] : '';
    }
}
