<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Tkotosz\NoThrow\NoThrow;

/**
 * Adobe's Developer Console API (what `aio console` reads): the organizations the login belongs
 * to, their projects, a project's workspaces. Asked with `aio`'s client id as its API key.
 */
final readonly class ConsoleApi
{
    public const string URL = 'https://developers.adobe.io/console';

    /** `aio`'s IMS client id: the Console API takes it as the API key of the tokens it gave */
    private const string API_KEY = 'aio-cli-console-auth';

    #[NoThrow]
    public function __construct(private AdobeApi $api, private string $url = self::URL)
    {
    }

    /** @return list<ConsoleItem>|AdobeCallFailed */
    public function organizations(AdobeLogin $login): array|AdobeCallFailed
    {
        return $this->items($login, '/organizations');
    }

    /** @return list<ConsoleItem>|AdobeCallFailed */
    public function projects(AdobeLogin $login, ConsoleItem $org): array|AdobeCallFailed
    {
        return $this->items($login, '/organizations/' . rawurlencode($org->id) . '/projects');
    }

    /** @return list<ConsoleItem>|AdobeCallFailed */
    public function workspaces(AdobeLogin $login, ConsoleItem $org, ConsoleItem $project): array|AdobeCallFailed
    {
        return $this->items(
            $login,
            '/organizations/' . rawurlencode($org->id) . '/projects/' . rawurlencode($project->id) . '/workspaces',
        );
    }

    /** @return list<ConsoleItem>|AdobeCallFailed */
    private function items(AdobeLogin $login, string $path): array|AdobeCallFailed
    {
        $answer = $this->api->get($login, $this->url . $path, ['x-api-key' => self::API_KEY]);
        if ($answer instanceof AdobeCallFailed) {
            return $answer;
        }
        $items = [];
        foreach ($answer as $item) {
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            if (is_array($item) && (is_string($id) || is_int($id))) {
                $items[] = new ConsoleItem(
                    (string) $id,
                    self::text($item, 'name'),
                    self::text($item, 'title'),
                    self::text($item, 'code'),
                );
            }
        }

        return $items;
    }

    /** @param array<mixed> $item */
    #[NoThrow]
    private static function text(array $item, string $key): string
    {
        return is_string($item[$key] ?? null) ? $item[$key] : '';
    }
}
