<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Safe\Exceptions\SafeExceptionInterface;

use function Safe\chmod;
use function Safe\fileperms;
use function Safe\rename;

/**
 * The phar running replaced by the download: the download given the phar's permissions, then
 * renamed over it, which is atomic on one file system (a run started meanwhile gets the old or the
 * new phar, never half of one; this run keeps the old one open).
 */
final readonly class Replace
{
    public function __invoke(Downloaded $downloaded): Updated|UpdateFailed
    {
        $path = $downloaded->update->request->path;
        if (!is_file($path)) {
            TemporaryFile::remove($downloaded->file);

            return new UpdateFailed("can't replace $path: it is not there any more");
        }
        try {
            chmod($downloaded->file, fileperms($path) & 0o777);
            rename($downloaded->file, $path);
        } catch (SafeExceptionInterface $failed) {
            TemporaryFile::remove($downloaded->file);

            return new UpdateFailed("can't replace $path: {$failed->getMessage()}");
        }

        return new Updated($path, $downloaded->update->request->version, $downloaded->update->release->version);
    }
}
