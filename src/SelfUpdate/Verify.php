<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

use function Safe\hash_file;

/**
 * The download is what the release published: its SHA-256 matches the release's checksum file,
 * and it runs on this PHP, saying the release's version (`--version`). Otherwise it is deleted.
 */
final readonly class Verify
{
    #[NoThrow]
    public function __construct(private Releases $releases)
    {
    }

    public function __invoke(Downloaded $downloaded): Downloaded|UpdateFailed
    {
        $failed = $this->check($downloaded);
        if ($failed !== null) {
            TemporaryFile::remove($downloaded->file);

            return $failed;
        }

        return $downloaded;
    }

    private function check(Downloaded $downloaded): ?UpdateFailed
    {
        $release = $downloaded->update->release;
        $checksum = $this->releases->read($release->checksumUrl);
        if ($checksum instanceof UpdateFailed) {
            return $checksum;
        }
        $expected = strtolower(substr(trim($checksum), 0, 64));
        $actual = hash_file('sha256', $downloaded->file);
        if (!hash_equals($actual, $expected)) {
            return new UpdateFailed("the download of $release->version doesn't match its checksum: not installed");
        }
        $process = new Process([PHP_BINARY, $downloaded->file, '--version', '--no-ansi']);
        try {
            $process->run();
        } catch (ExceptionInterface $broke) {
            return new UpdateFailed("the download of $release->version doesn't run: {$broke->getMessage()}");
        }
        if (!$process->isSuccessful() || !str_contains($process->getOutput(), $release->version)) {
            return new UpdateFailed(
                "the download of $release->version doesn't run on this PHP (" . PHP_VERSION . '): '
                . trim($process->getErrorOutput() . $process->getOutput()),
            );
        }

        return null;
    }
}
