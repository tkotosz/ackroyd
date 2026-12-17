<?php

declare(strict_types=1);

namespace Ackroyd\Mesh\Request;

use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Mesh\MeshError;
use Ackroyd\Core\Mesh\MeshRequest;
use Ackroyd\Core\Mesh\SourceCall;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * One request: its calls to the sources as a table (each with its status, time, `x-request-id`
 * and `x-platform-server`; the failed ones first), what it was as a note, its errors as a warning.
 * No header but those two, no query variables: they may hold credentials and personal data.
 */
final readonly class ShowRequest
{
    public const array COLUMNS = ['call', 'status', 'ms', 'x-request-id', 'x-platform-server', 'failed'];

    #[NoThrow]
    public function __construct(private MeshApi $api)
    {
    }

    public function __invoke(RequestAsked $asked): Outcome|NoSuchRequest|AdobeCallFailed
    {
        $mesh = $asked->accessed->mesh;
        $request = $this->api->request($asked->accessed->login, $mesh, $asked->ray);
        if (!$request instanceof MeshRequest) {
            return $request ?? new NoSuchRequest($asked->ray, $mesh->label());
        }
        $log = $request->log();
        $calls = $log->calls;
        usort($calls, static fn (SourceCall $a, SourceCall $b): int => $b->failed() <=> $a->failed());
        $rows = array_map(static fn (SourceCall $call): array => [
            'call' => $call->name(),
            'status' => $call->status,
            'ms' => $call->milliseconds,
            'x-request-id' => $call->requestId,
            'x-platform-server' => $call->platformServer,
            'failed' => $call->failed(),
        ], $calls);
        $operation = $request->operation();
        $failed = count($log->failedCalls());
        $outcome = Outcome::table(Table::of($rows, self::COLUMNS))->with(
            Tone::Note,
            sprintf(
                'Request %s of the %s, %s UTC: %s%s, status %s, outcome %s.',
                $request->rayId !== '' ? $request->rayId : $asked->ray,
                $mesh->label(),
                gmdate('Y-m-d H:i:s', intdiv($request->timeMs, 1000)),
                $request->method !== '' ? $request->method : '?',
                $operation === '' ? '' : " $operation",
                $request->status ?? '?',
                $request->outcome !== '' ? $request->outcome : '?',
            ),
            match (true) {
                $calls === [] => 'Its log has no calls to the sources.',
                $failed === 0 => count($calls) === 1
                    ? 'Its one call to a source succeeded.'
                    : 'Its ' . count($calls) . ' calls to the sources succeeded.',
                default => "$failed of its " . count($calls) . ' calls to the sources failed.',
            },
        );
        if ($log->errors !== []) {
            $outcome = $outcome->with(Tone::Warning, ...array_map(self::error(...), $log->errors));
        }

        return $log->readable
            ? $outcome
            : $outcome->with(
                Tone::Warning,
                'Its log could not be read as the mesh writes it: what it says may be missing here.',
            );
    }

    #[NoThrow]
    private static function error(MeshError $error): string
    {
        return $error->message
            . ($error->fastlyXid === null ? '' : " (Fastly $error->fastlyNode, XID $error->fastlyXid)");
    }
}
