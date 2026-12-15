<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Versions;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/** The service's latest versions, newest first, as a table; its name and active version as a note. */
final readonly class ShowVersions
{
    public const array COLUMNS = ['version', 'active', 'locked', 'updated', 'comment'];

    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(VersionsRequest $request): Outcome|FastlyFailed
    {
        $details = $this->api->get($request->credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        $rows = [];
        foreach (is_array($details['versions'] ?? null) ? $details['versions'] : [] as $version) {
            if (is_array($version) && is_int($version['number'] ?? null)) {
                $rows[] = [
                    'version' => $version['number'],
                    'active' => ($version['active'] ?? false) === true,
                    'locked' => ($version['locked'] ?? false) === true,
                    'updated' => is_string($version['updated_at'] ?? null) ? $version['updated_at'] : null,
                    'comment' => is_string($version['comment'] ?? null) ? trim($version['comment']) : '',
                ];
            }
        }
        usort($rows, static fn (array $a, array $b): int => $b['version'] <=> $a['version']);
        $active = array_values(array_filter($rows, static fn (array $row): bool => $row['active']));
        $name = is_string($details['name'] ?? null) ? $details['name'] : $request->credentials->serviceId;

        return Outcome::table(Table::of(array_slice($rows, 0, max(1, $request->input->limit)), self::COLUMNS))->with(
            Tone::Note,
            "Service $name: " . count($rows) . ' versions, '
            . ($active === [] ? 'none active.' : "version {$active[0]['version']} active."),
        );
    }
}
