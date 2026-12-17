<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Safe\Exceptions\SafeExceptionInterface;

use function Safe\chmod;
use function Safe\fileperms;

/**
 * The phar running replaced by the download: the download given the phar's permissions, its folder
 * checked writable, then swapped in (`Swap`: in production when this run ends, see `SwapAtExit`).
 */
final readonly class Replace
{
    public function __construct(private Swap $swap)
    {
    }

    public function __invoke(Downloaded $downloaded): Updated|UpdateFailed
    {
        $path = $downloaded->update->request->path;
        if (!is_file($path)) {
            TemporaryFile::remove($downloaded->file);

            return new UpdateFailed("can't replace $path: it is not there any more");
        }
        if (!is_writable(dirname($path))) {
            TemporaryFile::remove($downloaded->file);

            return new UpdateFailed("can't replace $path: its folder is not writable");
        }
        try {
            chmod($downloaded->file, fileperms($path) & 0o777);
            $this->swap->swap($downloaded->file, $path);
        } catch (SafeExceptionInterface $failed) {
            TemporaryFile::remove($downloaded->file);

            return new UpdateFailed("can't replace $path: {$failed->getMessage()}");
        }

        return new Updated($path, $downloaded->update->request->version, $downloaded->update->release->version);
    }
}
