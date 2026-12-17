<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Safe\Exceptions\SafeExceptionInterface;
use Safe\Exceptions\UrlException;
use SensitiveParameter;
use Tkotosz\NoThrow\NoThrow;

use function Safe\curl_exec;
use function Safe\curl_getinfo;
use function Safe\curl_init;
use function Safe\json_decode;
use function Safe\parse_url;

/**
 * Adobe's APIs read over HTTP: GET with `aio`'s token in the `Authorization` header and nowhere
 * else (not in a failure's message), and a download of a presigned URL, which carries its own
 * signature and is sent no token. Only GET: Ackroyd reads.
 */
final readonly class AdobeApi
{
    #[NoThrow]
    public function __construct(private int $timeout = 150, private int $downloadTimeout = 600)
    {
    }

    /**
     * @param array<string, string> $headers more headers (`x-api-key`)
     * @return array<mixed>|AdobeCallFailed the decoded answer
     */
    public function get(AdobeLogin $login, string $url, array $headers = []): array|AdobeCallFailed
    {
        return $this->json("Bearer $login->token", $url, $headers, AdobeCallFailed::LOGIN);
    }

    /**
     * The same, with a workspace's Runtime login (`user:key`, sent as Basic authorization).
     *
     * @return array<mixed>|AdobeCallFailed the decoded answer
     */
    public function getWithRuntimeLogin(
        #[SensitiveParameter]
        string $runtimeLogin,
        string $url,
    ): array|AdobeCallFailed {
        return $this->json('Basic ' . base64_encode($runtimeLogin), $url, [], AdobeCallFailed::RUNTIME);
    }

    /**
     * @param array<string, string> $headers
     * @param AdobeCallFailed::LOGIN|AdobeCallFailed::RUNTIME $sentWith
     * @return array<mixed>|AdobeCallFailed
     */
    private function json(
        #[SensitiveParameter]
        string $authorization,
        string $url,
        array $headers,
        string $sentWith,
    ): array|AdobeCallFailed {
        $lines = ["Authorization: $authorization", 'Accept: application/json'];
        foreach ($headers as $name => $value) {
            $lines[] = "$name: $value";
        }
        $answer = $this->call($url, $lines, $this->timeout);
        if ($answer instanceof AdobeCallFailed) {
            return new AdobeCallFailed($answer->call, $answer->status, $answer->said, $sentWith);
        }
        [$status, $body] = $answer;
        try {
            $decoded = json_decode($body, true);
        } catch (SafeExceptionInterface) {
            $decoded = null;
        }
        if ($status === 200 && is_array($decoded)) {
            return $decoded;
        }

        return new AdobeCallFailed(self::named($url), $status, self::said($decoded, $body), $sentWith);
    }

    /** What a presigned URL holds, downloaded into memory (never to a file); no token is sent. */
    public function download(string $url): string|AdobeCallFailed
    {
        $answer = $this->call($url, [], $this->downloadTimeout);
        if ($answer instanceof AdobeCallFailed) {
            return new AdobeCallFailed($answer->call, $answer->status, $answer->said, AdobeCallFailed::PRESIGNED);
        }
        [$status, $body] = $answer;

        return $status === 200
            ? $body
            : new AdobeCallFailed(self::named($url), $status, substr(trim($body), 0, 200), AdobeCallFailed::PRESIGNED);
    }

    /**
     * @param list<string> $headers
     * @return array{int, string}|AdobeCallFailed the status and the body
     */
    private function call(string $url, array $headers, int $timeout): array|AdobeCallFailed
    {
        try {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_ENCODING => '',
            ]);
            $body = (string) curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } catch (SafeExceptionInterface $failed) {
            return new AdobeCallFailed(self::named($url), 0, $failed->getMessage());
        }

        return [$status, $body];
    }

    /** `GET <path>`: the URL's path, without its host, query or signature. */
    public static function named(string $url): string
    {
        try {
            $path = parse_url($url, PHP_URL_PATH);
        } catch (UrlException) {
            $path = null;
        }

        return 'GET ' . (is_string($path) && $path !== '' ? $path : '/');
    }

    #[NoThrow]
    private static function said(mixed $decoded, string $body): string
    {
        if (is_array($decoded)) {
            foreach (['message', 'error_description', 'error', 'reason'] as $key) {
                if (is_string($decoded[$key] ?? null) && $decoded[$key] !== '') {
                    return $decoded[$key];
                }
            }
        }

        return substr(trim($body), 0, 200);
    }
}
