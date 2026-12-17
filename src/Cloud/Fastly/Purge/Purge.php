<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Core\Fastly\FastlyCredentials;
use Safe\Exceptions\UrlException;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;

use function Safe\parse_url;

/**
 * The purge, through Fastly's API: a URL (`POST /purge/<host and path>`, after making sure its
 * host is one of the active version's domains, so it is this service's cache), a surrogate key
 * (`POST /service/<id>/purge/<key>`) or everything (`POST /service/<id>/purge_all`). A hard
 * purge: what is purged is gone; with `--soft` (`Fastly-Soft-Purge: 1`, not for everything) it is
 * marked stale instead, as the Magento admin's soft purge does.
 */
final readonly class Purge
{
    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(PurgeService $service): Outcome|FastlyFailed|NotOnService|UrlPurgeRefused
    {
        $asked = $service->asked;
        $credentials = $service->credentials;
        $soft = $asked->input->soft;
        $headers = $soft ? ['Fastly-Soft-Purge: 1'] : [];
        $purged = match ($asked->kind) {
            PurgeAsked::URL => $this->purgeUrl($credentials, $asked->value, $headers),
            PurgeAsked::KEY => $this->api->post($credentials, '/purge/' . rawurlencode($asked->value), [], $headers),
            default => $this->api->post($credentials, '/purge_all'),
        };
        if ($purged instanceof FastlyFailed && $purged->status === 403 && $asked->kind === PurgeAsked::URL) {
            return new UrlPurgeRefused($asked->value, $purged->said);
        }
        if (!is_array($purged)) {
            return $purged;
        }
        $id = is_string($purged['id'] ?? null) ? " (purge id {$purged['id']})" : '';

        if ($soft) {
            return Outcome::success(
                "Soft-purged {$asked->what()} from Fastly service $credentials->serviceId$id: marked stale.",
                'Served stale while the next request revalidates it (within its stale-while-revalidate time), '
                . 'then fresh from the origin.',
            );
        }

        return Outcome::success(
            "Purged {$asked->what()} from Fastly service $credentials->serviceId$id.",
            match ($asked->kind) {
                PurgeAsked::URL => 'The next request for it goes to the origin.',
                PurgeAsked::KEY => 'Everything cached with that key: the next request for each goes to the origin.',
                default => 'Every request goes to the origin until the cache fills again.',
            },
        );
    }

    /**
     * @param list<string> $headers
     * @return array<mixed>|FastlyFailed|NotOnService
     */
    private function purgeUrl(
        FastlyCredentials $credentials,
        string $url,
        array $headers,
    ): array|FastlyFailed|NotOnService {
        $domains = $this->domains($credentials);
        if ($domains instanceof FastlyFailed) {
            return $domains;
        }
        try {
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        } catch (UrlException) {
            $host = '';
        }
        foreach ($domains as $domain) {
            if ($domain === $host || (str_starts_with($domain, '*.') && str_ends_with($host, substr($domain, 1)))) {
                return $this->api->purgeUrl($credentials, $url, $headers);
            }
        }

        return new NotOnService($host, $credentials->serviceId, $domains);
    }

    /** @return list<string>|FastlyFailed the active version's domains (none without an active version) */
    private function domains(FastlyCredentials $credentials): array|FastlyFailed
    {
        $details = $this->api->get($credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        $active = $details['active_version'] ?? null;
        $version = is_array($active) ? ($active['number'] ?? null) : null;
        if (!is_int($version)) {
            return [];
        }
        $listed = $this->api->get($credentials, "/version/$version/domain");
        if ($listed instanceof FastlyFailed) {
            return $listed;
        }
        $domains = [];
        foreach ($listed as $domain) {
            $name = is_array($domain) ? ($domain['name'] ?? null) : null;
            if (is_string($name)) {
                // Fastly keeps a domain in lower case
                $domains[] = $name;
            }
        }
        sort($domains);

        return $domains;
    }
}
