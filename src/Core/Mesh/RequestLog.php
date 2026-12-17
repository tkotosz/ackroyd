<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Safe\Exceptions\JsonException;
use Tkotosz\NoThrow\NoThrow;

use function Safe\json_decode;
use function Safe\json_encode;

/**
 * What a request's log says: the calls to its sources and the errors, each once (the mesh logs
 * some more than once), and whether the log could be read at all.
 */
final readonly class RequestLog
{
    /**
     * @param list<SourceCall> $calls
     * @param list<MeshError> $errors
     */
    #[NoThrow]
    public function __construct(public array $calls = [], public array $errors = [], public bool $readable = true)
    {
    }

    /** Read from a request's `Logs` and `Exceptions` (Python literals). */
    public static function read(string $logs, string $exceptions): self
    {
        $entries = PythonLiteral::parse($logs === '' ? '[]' : $logs);
        $thrown = PythonLiteral::parse($exceptions === '' ? '[]' : $exceptions);
        $calls = [];
        $errors = [];
        foreach (is_array($entries) ? $entries : [] as $entry) {
            $message = is_array($entry) && is_array($entry['Message'] ?? null) ? $entry['Message'] : [];
            $parts = array_values(array_filter($message, is_string(...)));
            if (str_starts_with(trim(MeshError::withoutColours($parts[0] ?? '')), 'HTTP Details') && isset($parts[1])) {
                foreach (self::details($parts[1]) as $details) {
                    $call = SourceCall::from($details);
                    $calls[serialize($call)] = $call;
                }
                continue;
            }
            $text = implode(' ', $parts);
            if (MeshError::isOne($text)) {
                $error = MeshError::from($text);
                $errors[serialize($error)] = $error;
            }
        }
        foreach (is_array($thrown) ? $thrown : [] as $exception) {
            $text = is_array($exception) ? self::exceptionText($exception) : (is_string($exception) ? $exception : '');
            if (trim($text) !== '') {
                $error = MeshError::from($text);
                $errors[serialize($error)] = $error;
            }
        }

        return new self(
            array_values($calls),
            array_values($errors),
            !$entries instanceof NotALiteral && !$thrown instanceof NotALiteral,
        );
    }

    /** @return list<SourceCall> the calls that failed: no answer, a 4xx or a 5xx */
    #[NoThrow]
    public function failedCalls(): array
    {
        $failed = [];
        foreach ($this->calls as $call) {
            if ($call->failed()) {
                $failed[] = $call;
            }
        }

        return $failed;
    }

    /** @return list<array<mixed>> the entries of an `HTTP Details` JSON list */
    private static function details(string $json): array
    {
        try {
            $decoded = json_decode($json, true);
        } catch (JsonException) {
            return [];
        }

        return is_array($decoded) ? array_values(array_filter($decoded, is_array(...))) : [];
    }

    /** @param array<mixed> $exception */
    private static function exceptionText(array $exception): string
    {
        foreach (['message', 'Message', 'name', 'Name'] as $key) {
            if (is_string($exception[$key] ?? null) && $exception[$key] !== '') {
                return $exception[$key];
            }
        }

        return json_encode($exception);
    }
}
