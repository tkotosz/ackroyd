<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Ackroyd\Core\Error\FastlyFailed;
use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\curl_exec;
use function Safe\curl_getinfo;
use function Safe\curl_init;
use function Safe\curl_setopt;
use function Safe\json_decode;
use function Safe\preg_replace;

/**
 * Fastly's API, with a service's credentials: the token goes in the `Fastly-Key` header and
 * nowhere else (not in a failure's message). GET reads; POST and DELETE change something, and
 * only a `write` command calls them.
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
        return $this->call('GET', $credentials, "/service/{$credentials->serviceId}$path");
    }

    /**
     * @param string $path under the service: `/purge_all`, `/acl/<id>/entry`
     * @param array<string, string|int> $form the fields sent (form-encoded, as Fastly takes them)
     * @param list<string> $headers more headers (`Fastly-Soft-Purge: 1`)
     * @return array<mixed>|FastlyFailed the decoded answer
     */
    public function post(
        FastlyCredentials $credentials,
        string $path,
        array $form = [],
        array $headers = [],
    ): array|FastlyFailed {
        return $this->call('POST', $credentials, "/service/{$credentials->serviceId}$path", $form, $headers);
    }

    /**
     * @param string $path under the service: `/acl/<id>/entry/<id>`
     * @return array<mixed>|FastlyFailed the decoded answer
     */
    public function delete(FastlyCredentials $credentials, string $path): array|FastlyFailed
    {
        return $this->call('DELETE', $credentials, "/service/{$credentials->serviceId}$path");
    }

    /**
     * One URL purged (`POST /purge/<host and path>`, the URL without its scheme): Fastly finds the
     * service by the URL's host, so the caller makes sure the host is this service's.
     *
     * @param list<string> $headers more headers (`Fastly-Soft-Purge: 1`)
     * @return array<mixed>|FastlyFailed the decoded answer
     */
    public function purgeUrl(FastlyCredentials $credentials, string $url, array $headers = []): array|FastlyFailed
    {
        $path = '/purge/' . preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $url);

        return $this->call('POST', $credentials, $path, [], $headers);
    }

    /**
     * @param 'GET'|'POST'|'DELETE' $method
     * @param array<string, string|int>|null $form the fields of a POST
     * @param list<string> $headers more headers
     * @return array<mixed>|FastlyFailed
     */
    private function call(
        string $method,
        FastlyCredentials $credentials,
        string $path,
        ?array $form = null,
        array $headers = [],
    ): array|FastlyFailed {
        $call = "$method $path";
        try {
            $curl = curl_init("$this->url$path");
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => ["Fastly-Key: $credentials->token", 'Accept: application/json', ...$headers],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => $this->timeout,
            ]);
            if ($method === 'POST') {
                curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form ?? []));
            }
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
            : substr(trim(preg_replace('/\s+/', ' ', strip_tags($body))), 0, 200);

        return new FastlyFailed($call, $status, $said);
    }

    /** @param array<mixed> $answer */
    #[NoThrow]
    private static function text(array $answer, string $key): string
    {
        return is_string($answer[$key] ?? null) ? $answer[$key] : '';
    }
}
