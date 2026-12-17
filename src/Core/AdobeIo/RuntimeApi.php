<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AdobeCallFailed;
use Safe\Exceptions\JsonException;
use Tkotosz\NoThrow\NoThrow;

use function Safe\json_encode;

/**
 * Adobe I/O Runtime's API (Apache OpenWhisk's), read with a workspace's Runtime login: the
 * namespace's actions, its activations (newest first, filtered by action and time by the API),
 * one activation's result and its log lines. The API gives 50 of anything at most at a time.
 */
final readonly class RuntimeApi
{
    public const string URL = 'https://adobeioruntime.net/api/v1';
    public const int PAGE = 50;

    #[NoThrow]
    public function __construct(private AdobeApi $api, private string $url = self::URL)
    {
    }

    /** @return list<string>|AdobeCallFailed every action's path in the namespace (`package/action`), sorted */
    public function actions(RuntimeNamespace $namespace): array|AdobeCallFailed
    {
        $paths = [];
        do {
            $page = $this->get($namespace, '/actions?limit=' . self::PAGE . '&skip=' . count($paths));
            if ($page instanceof AdobeCallFailed) {
                return $page;
            }
            foreach ($page as $action) {
                $name = is_array($action) && is_string($action['name'] ?? null) ? $action['name'] : '';
                $in = is_array($action) && is_string($action['namespace'] ?? null) ? $action['namespace'] : '';
                // `<namespace>/<package>` for an action in a package, `<namespace>` otherwise
                $paths[] = str_contains($in, '/') ? explode('/', $in)[1] . "/$name" : $name;
            }
        } while (count($page) === self::PAGE);
        sort($paths);

        return $paths;
    }

    /**
     * One page of activations, newest first.
     *
     * @param string|null $action an action's path (`package/action`)
     * @param int|null $sinceMs from this time (milliseconds), included
     * @param int|null $untilMs up to this time, included
     * @return list<Activation>|AdobeCallFailed
     */
    public function activations(
        RuntimeNamespace $namespace,
        ?string $action,
        ?int $sinceMs,
        ?int $untilMs,
        int $skip,
    ): array|AdobeCallFailed {
        // a null leaves its parameter out
        $query = ['limit' => self::PAGE, 'skip' => $skip, 'name' => $action, 'since' => $sinceMs, 'upto' => $untilMs];
        $page = $this->get($namespace, '/activations?' . http_build_query($query));
        if ($page instanceof AdobeCallFailed) {
            return $page;
        }
        $activations = [];
        foreach ($page as $listed) {
            $activation = Activation::from($listed);
            if ($activation !== null) {
                $activations[] = $activation;
            }
        }

        return $activations;
    }

    /** @return list<string>|AdobeCallFailed an activation's log lines, as the action wrote them (`<time> stdout: …`) */
    public function logs(RuntimeNamespace $namespace, Activation $activation): array|AdobeCallFailed
    {
        $answer = $this->get($namespace, '/activations/' . rawurlencode($activation->id) . '/logs');
        if ($answer instanceof AdobeCallFailed) {
            return $answer;
        }

        $lines = [];
        foreach (is_array($answer['logs'] ?? null) ? $answer['logs'] : [] as $line) {
            if (is_string($line)) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /** The error an activation that failed gave (its result's `error`), '' when it gave none. */
    public function error(RuntimeNamespace $namespace, Activation $activation): string|AdobeCallFailed
    {
        $answer = $this->get($namespace, '/activations/' . rawurlencode($activation->id));
        if ($answer instanceof AdobeCallFailed) {
            return $answer;
        }
        $response = is_array($answer['response'] ?? null) ? $answer['response'] : [];
        $result = is_array($response['result'] ?? null) ? $response['result'] : [];
        $error = $result['error'] ?? null;

        return match (true) {
            $error === null => '',
            is_string($error) => $error,
            default => self::json($error),
        };
    }

    private static function json(mixed $error): string
    {
        try {
            return json_encode($error, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException) {
            return '(an error that is not text)';
        }
    }

    /** @return array<mixed>|AdobeCallFailed */
    private function get(RuntimeNamespace $namespace, string $path): array|AdobeCallFailed
    {
        return $this->api->getWithRuntimeLogin(
            $namespace->login,
            $this->url . '/namespaces/' . rawurlencode($namespace->name) . $path,
        );
    }
}
