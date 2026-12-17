<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Recent;

use Ackroyd\Core\AdobeIo\MeshAccessed;
use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\AdobeIo\RecentRequest;
use Ackroyd\Core\Error\AdobeCallFailed;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** The mesh's recent requests, newest first: RayID, time (UTC), status, level. */
final readonly class ShowRecent
{
    public const array COLUMNS = ['ray', 'time', 'status', 'level'];

    #[NoThrow]
    public function __construct(private MeshApi $api)
    {
    }

    public function __invoke(MeshAccessed $accessed): Outcome|AdobeCallFailed
    {
        $requests = $this->api->recent($accessed->login, $accessed->mesh);
        if ($requests instanceof AdobeCallFailed) {
            return $requests;
        }
        usort($requests, static fn (RecentRequest $a, RecentRequest $b): int => $b->timeMs <=> $a->timeMs);
        $rows = array_map(static fn (RecentRequest $request): array => [
            'ray' => $request->rayId,
            'time' => self::time($request->timeMs),
            'status' => $request->status,
            'level' => $request->level,
        ], $requests);
        $count = count($rows);

        return Outcome::table(Table::of($rows, self::COLUMNS))->with(
            Tone::Note,
            ($count === 1 ? '1 recent request' : "$count recent requests") . " of the {$accessed->mesh->label()}"
            . ($count === 0 ? '.' : ', times in UTC.'),
            'mesh:logs:request <ray> shows one; mesh:logs --since reads any time of the last 30 days.',
        );
    }

    #[NoThrow]
    public static function time(int $milliseconds): string
    {
        return gmdate('Y-m-d H:i:s', intdiv($milliseconds, 1000));
    }
}
