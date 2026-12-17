<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\Target;
use Safe\Exceptions\UrlException;

use function Safe\parse_url;

/** Exactly one of --url, --key and --all, checked before anything is asked; a URL http or https. */
final readonly class CheckPurgeOptions
{
    public const string ONE = 'one of --url, --key and --all';

    public function __invoke(PurgeFastlyInput $input): PurgeAsked|BadPurgeOptions
    {
        $url = $input->url === null || trim($input->url) === '' ? null : trim($input->url);
        $key = $input->key === null || trim($input->key) === '' ? null : trim($input->key);
        $given = count(array_filter(
            [$url, $key, $input->all ? 'all' : null],
            static fn (?string $value): bool => $value !== null,
        ));
        if ($given !== 1) {
            return new BadPurgeOptions(['purge' => self::ONE . ($given === 0 ? '' : ', not more')]);
        }
        if ($input->soft && $input->all) {
            return new BadPurgeOptions(['soft' => 'not with --all: Fastly purges everything only hard']);
        }
        $target = new Target($input->project, $input->environment);
        if ($key === '.' || $key === '..') {
            return new BadPurgeOptions(['key' => 'a surrogate key other than . or ..']);
        }
        if ($url !== null) {
            try {
                if (parse_url($url, PHP_URL_USER) !== null) {
                    return new BadPurgeOptions(['url' => 'a URL without credentials']);
                }
                // curl resolves parent directories against the API path, including the host we checked.
                if (in_array('..', explode('/', (string) parse_url($url, PHP_URL_PATH)), true)) {
                    return new BadPurgeOptions(['url' => 'a URL without parent directory segments']);
                }
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                $host = parse_url($url, PHP_URL_HOST);
            } catch (UrlException) {
                $scheme = $host = null;
            }

            return filter_var($url, FILTER_VALIDATE_URL) === false
                || !in_array($scheme, ['http', 'https'], true)
                || !is_string($host)
                ? new BadPurgeOptions(['url' => 'an http or https URL, e.g. https://www.example.com/page'])
                : new PurgeAsked($input, $target, PurgeAsked::URL, $url);
        }

        return $key !== null
            ? new PurgeAsked($input, $target, PurgeAsked::KEY, $key)
            : new PurgeAsked($input, $target, PurgeAsked::ALL);
    }
}
