<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Ackroyd\Core\Error\NoMesh;
use Ackroyd\Core\Mesh\MeshRequest;
use DateTimeImmutable;
use DateTimeZone;
use Tkotosz\NoThrow\NoThrow;

/**
 * API Mesh's admin API (what `aio api-mesh` calls): a workspace's mesh, its recent requests, one
 * request by its RayID, and its logs of a time range as files to download (presigned URLs, kept
 * for a short time). Asked with the API key of `aio`'s API Mesh plugin, a public constant of it
 * that may change: `ACKROYD_MESH_API_KEY` names another.
 */
final readonly class MeshApi
{
    public const string URL = 'https://graph.adobe.io/api-admin';
    public const string API_KEY = 'adobe-graph-prod';
    public const string KEY_SETTING = 'ACKROYD_MESH_API_KEY';

    #[NoThrow]
    public function __construct(
        private AdobeApi $api,
        private string $url = self::URL,
        private string $apiKey = self::API_KEY,
    ) {
    }

    /** The workspace's mesh (its id), or none: the API answers 404 (or 400) for a workspace without one. */
    public function mesh(AdobeLogin $login, AdobeWorkspace $workspace): Mesh|NoMesh|AdobeCallFailed
    {
        $answer = $this->api->get($login, $this->workspaceUrl($workspace) . '/mesh', [
            'x-api-key' => $this->apiKey,
            'workspaceName' => $workspace->workspace->title !== ''
                ? $workspace->workspace->title
                : $workspace->workspace->name,
        ]);
        if ($answer instanceof AdobeCallFailed) {
            return in_array($answer->status, [400, 404], true)
                ? new NoMesh($workspace->label(), $answer->said)
                : $answer;
        }
        $id = $answer['meshId'] ?? null;

        return is_string($id) && $id !== '' ? new Mesh($workspace, $id) : new NoMesh($workspace->label());
    }

    /** @return list<RecentRequest>|AdobeCallFailed the mesh's recent requests, as the API lists them */
    public function recent(AdobeLogin $login, Mesh $mesh): array|AdobeCallFailed
    {
        $answer = $this->get($login, $mesh, '/logs/list');
        if ($answer instanceof AdobeCallFailed) {
            return $answer;
        }
        $requests = [];
        foreach ($answer as $request) {
            if (is_array($request) && is_string($request['rayId'] ?? null)) {
                $requests[] = new RecentRequest(
                    $request['rayId'],
                    is_numeric($request['timestamp'] ?? null) ? (int) $request['timestamp'] : 0,
                    is_numeric($request['responseStatus'] ?? null) ? (int) $request['responseStatus'] : null,
                    is_string($request['level'] ?? null) ? $request['level'] : '',
                );
            }
        }

        return $requests;
    }

    /** One request by its RayID; null when the API has no log of it (it answers 404). */
    public function request(AdobeLogin $login, Mesh $mesh, string $rayId): MeshRequest|null|AdobeCallFailed
    {
        $answer = $this->get($login, $mesh, '/logs/' . rawurlencode($rayId));
        if ($answer instanceof AdobeCallFailed) {
            return $answer->status === 404 ? null : $answer;
        }

        return MeshRequest::fromApi($answer);
    }

    /**
     * The files holding the mesh's logs from one time to another (the API takes 30 minutes at most).
     *
     * @return list<MeshLogFile>|AdobeCallFailed
     */
    public function logFiles(
        AdobeLogin $login,
        Mesh $mesh,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
    ): array|AdobeCallFailed {
        $utc = new DateTimeZone('UTC');
        $answer = $this->get($login, $mesh, sprintf(
            '/logs?startDateTime=%s&endDateTime=%s',
            $from->setTimezone($utc)->format('Ymd\THis'),
            $to->setTimezone($utc)->format('Ymd\THis'),
        ));
        if ($answer instanceof AdobeCallFailed) {
            return $answer;
        }
        $files = [];
        foreach (is_array($answer['presignedUrls'] ?? null) ? $answer['presignedUrls'] : [] as $file) {
            if (is_array($file) && is_string($file['url'] ?? null)) {
                $files[] = new MeshLogFile(
                    is_string($file['key'] ?? null) ? $file['key'] : '',
                    $file['url'],
                    is_numeric($file['size'] ?? null) ? (int) $file['size'] : 0,
                );
            }
        }

        return $files;
    }

    /** A log file's CSV rows (no header row), downloaded into memory. */
    public function download(MeshLogFile $file): string|AdobeCallFailed
    {
        return $this->api->download($file->url);
    }

    /** @return array<mixed>|AdobeCallFailed */
    private function get(AdobeLogin $login, Mesh $mesh, string $path): array|AdobeCallFailed
    {
        return $this->api->get(
            $login,
            $this->workspaceUrl($mesh->workspace) . '/meshes/' . self::segment($mesh->id) . $path,
            ['x-api-key' => $this->apiKey],
        );
    }

    #[NoThrow]
    private function workspaceUrl(AdobeWorkspace $workspace): string
    {
        return $this->url
            . '/organizations/' . self::segment($workspace->org->code)
            . '/projects/' . self::segment($workspace->project->id)
            . '/workspaces/' . self::segment($workspace->workspace->id);
    }

    /** A path segment, encoded; an org code's `@` left as `aio` sends it (`…@AdobeOrg`). */
    #[NoThrow]
    private static function segment(string $value): string
    {
        return str_replace('%40', '@', rawurlencode($value));
    }
}
