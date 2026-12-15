<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Tkotosz\NoThrow\NoThrow;

/**
 * The version to read: `--fastly-version`, else the active one (the service's details). A diff's
 * versions are its own; a negative one counts back from the latest (-1 is the latest), resolved
 * here from the service's versions: Fastly's API answers 404 to a negative number.
 */
final readonly class FindVersion
{
    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(FastlyService $service): VclVersion|FastlyFailed|NotInVcl
    {
        $request = $service->request;
        $given = $request->input->fastlyVersion;
        $from = $request->diffFrom;
        $to = $request->diffTo;
        $isDiff = $from !== null && $to !== null;
        if ($given !== null || ($isDiff && $from > 0 && $to > 0)) {
            return new VclVersion($service, $given ?? 0, false, $from, $to);
        }
        $details = $this->api->get($service->credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        if ($isDiff) {
            $numbers = self::numbers($details);
            $resolved = [];
            foreach ([$from, $to] as $number) {
                $at = $number < 0 ? count($numbers) + $number : null;
                $resolved[] = $at === null ? $number : ($numbers[$at] ?? null);
                if (end($resolved) === null) {
                    return new NotInVcl("No version $number: the service has " . count($numbers) . ' versions.');
                }
            }

            return new VclVersion($service, 0, false, (int) $resolved[0], (int) $resolved[1]);
        }
        $active = $details['active_version'] ?? null;
        $number = is_array($active) ? ($active['number'] ?? null) : null;

        return is_int($number)
            ? new VclVersion($service, $number, true)
            : new NotInVcl(
                'The service has no active version: --fastly-version picks one (cloud:fastly:versions lists them).',
            );
    }

    /**
     * @param array<mixed> $details
     * @return list<int> the service's version numbers, oldest first
     */
    #[NoThrow]
    private static function numbers(array $details): array
    {
        $numbers = [];
        foreach (is_array($details['versions'] ?? null) ? $details['versions'] : [] as $version) {
            if (is_array($version) && is_int($version['number'] ?? null)) {
                $numbers[] = $version['number'];
            }
        }
        sort($numbers);

        return $numbers;
    }
}
