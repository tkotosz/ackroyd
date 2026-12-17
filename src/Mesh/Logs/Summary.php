<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Logs;

use Ackroyd\Core\Mesh\MeshRequest;
use Tkotosz\NoThrow\NoThrow;

/**
 * The logs read so far, summed up as they are read (the files are never kept): how many rows and
 * requests, each status, and the requests that failed (a call to a source failed, an error was
 * logged, or the request's own status was a 4xx or 5xx). The mesh logs each request twice: a
 * RayID seen in this piece of the time or the one before is counted once.
 */
final class Summary
{
    public int $rows = 0;
    public int $requests = 0;
    /** @var array<int|string, int> status => requests (`?` for none) */
    public array $statuses = [];
    /** @var list<FailedRequest> */
    public array $failed = [];
    /** how many of the requests that may have failed had a log that could not be read */
    public int $unreadable = 0;
    /** @var array<string, true> */
    private array $seen = [];
    /** @var array<string, true> */
    private array $seenBefore = [];

    public function add(MeshRequest $request): void
    {
        ++$this->rows;
        if (isset($this->seen[$request->rayId])) {
            return;
        }
        $this->seen[$request->rayId] = true;
        if (isset($this->seenBefore[$request->rayId])) {
            return;
        }
        ++$this->requests;
        $status = $request->status === null ? '?' : (string) $request->status;
        $this->statuses[$status] = ($this->statuses[$status] ?? 0) + 1;
        if (!$request->mayHaveFailed()) {
            return;
        }
        $log = $request->log();
        if (!$log->readable) {
            ++$this->unreadable;
        }
        $calls = $log->failedCalls();
        if (
            $calls !== []
            || $log->errors !== []
            || ($request->status ?? 0) >= 400
            || !in_array($request->outcome, ['', 'ok'], true)
        ) {
            $this->failed[] = new FailedRequest(
                $request->rayId,
                $request->timeMs,
                $request->operation(),
                $request->status,
                $calls,
                $log->errors,
            );
        }
    }

    /** The next piece of the time begins: only its RayIDs and the last piece's are kept. */
    #[NoThrow]
    public function nextWindow(): void
    {
        $this->seenBefore = $this->seen;
        $this->seen = [];
    }
}
