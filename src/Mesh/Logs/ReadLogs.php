<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Mesh\MeshRequest;
use Generator;
use SplFileObject;
use SplTempFileObject;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Progress;

/**
 * Each piece of the time read in turn: its files listed, each downloaded into memory, its rows
 * summed up (only those of the piece's time: the files reach past its ends), then let go.
 * Nothing is written: the logs hold requests' headers. The progress is drawn piece by piece.
 */
final readonly class ReadLogs
{
    public const string PROGRESS = 'Reading the mesh\'s logs';

    #[NoThrow]
    public function __construct(private MeshApi $api)
    {
    }

    /** @return Generator<int, Progress, mixed, LogsRead|AdobeCallFailed> */
    #[Effects]
    public function __invoke(LogsFound $found): Generator
    {
        $summary = new Summary();
        $windows = $found->asked->windows;
        $login = $found->accessed->login;
        foreach ($windows as $done => $window) {
            yield new Progress($done, count($windows), self::PROGRESS);
            $files = $this->api->logFiles($login, $found->accessed->mesh, $window->from, $window->to);
            if ($files instanceof AdobeCallFailed) {
                return $files;
            }
            foreach ($files as $file) {
                $rows = $this->api->download($file);
                if ($rows instanceof AdobeCallFailed) {
                    return $rows;
                }
                foreach (self::rows($rows) as $row) {
                    $request = MeshRequest::fromRow($row);
                    // the files reach past the piece's ends: a request counts in the piece holding its time
                    if ($request !== null && self::holds($window, $request)) {
                        $summary->add($request);
                    }
                }
            }
            $summary->nextWindow();
        }
        yield new Progress(count($windows), count($windows), self::PROGRESS);

        return new LogsRead($found, $summary);
    }

    #[NoThrow]
    private static function holds(Window $window, MeshRequest $request): bool
    {
        return $request->timeMs >= $window->from->getTimestamp() * 1000
            && $request->timeMs < $window->to->getTimestamp() * 1000;
    }

    /**
     * A log file's CSV rows (RFC 4180: a field may hold quotes and line ends), read from memory
     * only (a negative limit: never a temporary file).
     *
     * @return Generator<int, list<string|null>>
     */
    private static function rows(string $csv): Generator
    {
        $file = new SplTempFileObject(-1);
        $file->fwrite($csv);
        $file->rewind();
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);
        $file->setCsvControl(',', '"', '');
        foreach ($file as $row) {
            if (is_array($row)) {
                yield array_map(
                    static fn (mixed $value): ?string => is_string($value) ? $value : null,
                    array_values($row),
                );
            }
        }
    }
}
