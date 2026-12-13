<?php

declare(strict_types=1);

namespace Ackroyd\SelfUpdate;

use Tkotosz\NoThrow\NoThrow;

/** The release's phar downloaded beside the phar running, under a name of its own. */
final readonly class Download
{
    #[NoThrow]
    public function __construct(private Releases $releases)
    {
    }

    public function __invoke(Update $update): Downloaded|UpdateFailed
    {
        $folder = dirname($update->request->path);
        if (!is_writable($folder)) {
            return new UpdateFailed(
                "$folder can't be written to: run it as the user who installed it, or install it again",
            );
        }
        $file = "$folder/.ackroyd-" . bin2hex(random_bytes(6)) . '.phar';
        $failed = $this->releases->download($update->release->pharUrl, $file);
        if ($failed !== null) {
            TemporaryFile::remove($file);

            return $failed;
        }

        return new Downloaded($update, $file);
    }
}
