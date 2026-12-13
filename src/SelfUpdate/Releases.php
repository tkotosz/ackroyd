<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Safe\Exceptions\SafeExceptionInterface;
use Tkotosz\NoThrow\NoThrow;

use function Safe\copy;
use function Safe\file_get_contents;
use function Safe\json_decode;

/**
 * Ackroyd's releases on GitHub: the latest one, and its files. The API's address is
 * `ACKROYD_RELEASES_URL` when set (the tests serve releases of their own). Plain HTTP through PHP's
 * streams: two requests need no client.
 */
final readonly class Releases
{
    public const string LATEST = 'https://api.github.com/repos/tkotosz/ackroyd/releases/latest';
    public const string PHAR = 'ackroyd.phar';
    public const string CHECKSUM = 'ackroyd.phar.sha256';

    #[NoThrow]
    public function __construct(private string $latestUrl = self::LATEST)
    {
    }

    /** The latest release, with its phar and checksum files. */
    public function latest(): Release|UpdateFailed
    {
        try {
            // @: PHP's warning would be printed too; the failure says it
            $release = json_decode(@file_get_contents($this->latestUrl, context: self::context()), true);
        } catch (SafeExceptionInterface $failed) {
            return new UpdateFailed("can't read the latest release ($this->latestUrl): {$failed->getMessage()}");
        }
        if (!is_array($release) || !isset($release['tag_name']) || !is_string($release['tag_name'])) {
            return new UpdateFailed("the latest release ($this->latestUrl) names no version");
        }
        $assets = [];
        foreach (is_array($release['assets'] ?? null) ? $release['assets'] : [] as $asset) {
            if (
                is_array($asset)
                && is_string($asset['name'] ?? null)
                && is_string($asset['browser_download_url'] ?? null)
            ) {
                $assets[$asset['name']] = $asset['browser_download_url'];
            }
        }
        foreach ([self::PHAR, self::CHECKSUM] as $name) {
            if (!isset($assets[$name])) {
                return new UpdateFailed("the release {$release['tag_name']} has no $name");
            }
        }

        return new Release(ltrim($release['tag_name'], 'v'), $assets[self::PHAR], $assets[self::CHECKSUM]);
    }

    /** A release's file, written to `$to`. */
    public function download(string $url, string $to): null|UpdateFailed
    {
        try {
            @copy($url, $to, self::context());
        } catch (SafeExceptionInterface $failed) {
            return new UpdateFailed("can't download $url: {$failed->getMessage()}");
        }

        return null;
    }

    /** A small file's content (the checksum). */
    public function read(string $url): string|UpdateFailed
    {
        try {
            return @file_get_contents($url, context: self::context());
        } catch (SafeExceptionInterface $failed) {
            return new UpdateFailed("can't download $url: {$failed->getMessage()}");
        }
    }

    /**
     * @return resource GitHub's API refuses a request without a User-Agent. PHP follows redirects (the
     *     assets are served from elsewhere) and waits default_socket_timeout by itself.
     */
    #[NoThrow]
    private static function context()
    {
        return stream_context_create(['http' => [
            'header' => "User-Agent: ackroyd\r\nAccept: application/vnd.github+json\r\n",
        ]]);
    }
}
