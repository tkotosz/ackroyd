<?php

declare(strict_types=1);

namespace Ackroyd\Core;

use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\curl_exec;
use function Safe\curl_getinfo;
use function Safe\curl_init;

/**
 * The address the world sees requests through a SOCKS proxy come from: a page that answers with
 * the caller's IP (`ACKROYD_IP_CHECK_URL`, api.ipify.org by default), asked through the proxy. It
 * proves the proxy works, and says which IP an allowlist must hold.
 */
final readonly class EgressIp
{
    public const string SETTING = 'ACKROYD_IP_CHECK_URL';
    public const string DEFAULT = 'https://api.ipify.org';

    #[NoThrow]
    public function __construct(public string $url = self::DEFAULT, private int $timeout = 15)
    {
    }

    public function through(int $port): string|EgressUnknown
    {
        try {
            $curl = curl_init($this->url);
            curl_setopt_array($curl, [
                CURLOPT_PROXY => "socks5h://127.0.0.1:$port",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $this->timeout,
                CURLOPT_TIMEOUT => $this->timeout,
            ]);
            $body = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } catch (SafeExceptionInterface $failed) {
            return new EgressUnknown($this->url, $failed->getMessage());
        }
        $ip = is_string($body) ? trim($body) : '';
        if ($status !== 200 || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return new EgressUnknown($this->url, "HTTP $status, not an IP");
        }

        return $ip;
    }
}
