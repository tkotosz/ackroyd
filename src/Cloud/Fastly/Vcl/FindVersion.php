<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Vcl;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Tkotosz\NoThrow\NoThrow;

/**
 * The version to read: `--fastly-version`, else the active one; and a diff's two versions. A
 * negative number counts back from the latest (-1 is the latest), resolved here from the
 * service's versions: Fastly's API answers 404 to one. Only a diff of two positive versions needs
 * no list.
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
        $from = $request->diffFrom;
        $to = $request->diffTo;
        $isDiff = $from !== null && $to !== null;
        if ($isDiff && $from > 0 && $to > 0) {
            return new VclVersion($service, 0, false, $from, $to);
        }
        $details = $this->api->get($service->credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        $numbers = self::numbers($details);
        if ($isDiff) {
            $resolvedFrom = self::resolve($from, $numbers);
            $resolvedTo = self::resolve($to, $numbers);

            return is_int($resolvedFrom) && is_int($resolvedTo)
                ? new VclVersion($service, 0, false, $resolvedFrom, $resolvedTo)
                : ($resolvedFrom instanceof NotInVcl ? $resolvedFrom : $resolvedTo);
        }
        $active = $details['active_version'] ?? null;
        $activeNumber = is_array($active) && is_int($active['number'] ?? null) ? $active['number'] : null;
        $given = $request->input->fastlyVersion;
        if ($given === null) {
            return $activeNumber === null
                ? new NotInVcl(
                    'The service has no active version: --fastly-version picks one (cloud:fastly:versions lists them).',
                )
                : new VclVersion($service, $activeNumber, true);
        }
        $number = self::resolve($given, $numbers);

        return is_int($number) ? new VclVersion($service, $number, $number === $activeNumber) : $number;
    }

    /** @param list<int> $numbers oldest first */
    #[NoThrow]
    private static function resolve(int $version, array $numbers): int|NotInVcl
    {
        if ($version >= 0) {
            return $version;
        }

        return $numbers[count($numbers) + $version]
            ?? new NotInVcl("No version $version: the service has " . count($numbers) . ' versions.');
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
