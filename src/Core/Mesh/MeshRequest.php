<?php

declare(strict_types=1);

namespace Ackroyd\Core\Mesh;

use Safe\Exceptions\UrlException;
use Tkotosz\NoThrow\NoThrow;

use function Safe\parse_url;

/**
 * One request to a mesh, as its log has it (a row of the log files, or the API's answer for one
 * RayID): when, its RayID, method, URL, status, outcome and level, and its log and exceptions as
 * the mesh wrote them (read on demand: `log()`). The URL may hold a query's variables: only the
 * operation's name is taken from it.
 */
final readonly class MeshRequest
{
    /** The columns of a log file's rows, in their order (the files have no header row). */
    public const array COLUMNS = [
        'EventTimestampMs', 'Exceptions', 'Logs', 'Outcome', 'MeshId', 'RayID', 'URL', 'Request Method',
        'Response Status', 'Level',
    ];

    #[NoThrow]
    public function __construct(
        public string $rayId,
        public int $timeMs,
        public string $method,
        public string $url,
        public ?int $status,
        public string $outcome,
        public string $level,
        public string $logs = '[]',
        public string $exceptions = '[]',
    ) {
    }

    /** @param list<string|null> $row a log file's row; null when it has not its columns */
    #[NoThrow]
    public static function fromRow(array $row): ?self
    {
        if (count($row) !== count(self::COLUMNS)) {
            return null;
        }
        [$time, $exceptions, $logs, $outcome, , $rayId, $url, $method, $status, $level] = array_map(
            static fn (?string $value): string => $value ?? '',
            $row,
        );

        return new self(
            $rayId,
            is_numeric($time) ? (int) $time : 0,
            $method,
            $url,
            is_numeric($status) ? (int) $status : null,
            $outcome,
            $level,
            $logs,
            $exceptions,
        );
    }

    /** @param array<mixed> $answer the API's answer for one RayID */
    #[NoThrow]
    public static function fromApi(array $answer): self
    {
        return new self(
            self::text($answer, 'rayId'),
            self::number($answer, 'eventTimestampMs') ?? 0,
            self::text($answer, 'requestMethod'),
            self::text($answer, 'url'),
            self::number($answer, 'responseStatus'),
            self::text($answer, 'outcome'),
            self::text($answer, 'level'),
            self::text($answer, 'logs'),
            self::text($answer, 'exceptions'),
        );
    }

    /**
     * Whether it may have failed, from what is cheap to see: a 4xx or 5xx, an outcome not `ok`,
     * an error or exception in its log, or a source call without an answer or with a 4xx or 5xx. Only such
     * requests' logs are read.
     */
    #[NoThrow]
    public function mayHaveFailed(): bool
    {
        return ($this->status !== null && $this->status >= 400)
            || ($this->outcome !== '' && $this->outcome !== 'ok')
            || ($this->exceptions !== '' && $this->exceptions !== '[]')
            || MeshError::isOne($this->logs)
            // a source's status in an `HTTP Details` entry (JSON in the log; its quotes escaped when
            // the log's string is in double quotes)
            // @phpstan-ignore theCodingMachineSafe.function
            || preg_match('/\\\\?"status\\\\?": ?(?:[45]\d\d|null)\b/', $this->logs) === 1;
    }

    public function log(): RequestLog
    {
        return RequestLog::read($this->logs, $this->exceptions);
    }

    /**
     * The GraphQL operation, from the URL: its `operationName`, else the name in its query (`query
     * Cart`), else the query's first field (`Commerce_locationRecipes`); '' for a request whose
     * query is not in its URL (a POST).
     */
    public function operation(): string
    {
        try {
            $query = parse_url($this->url, PHP_URL_QUERY);
        } catch (UrlException) {
            return '';
        }
        if (!is_string($query)) {
            return '';
        }
        parse_str($query, $parameters);
        if (is_string($parameters['operationName'] ?? null) && $parameters['operationName'] !== '') {
            return $parameters['operationName'];
        }
        $graphql = is_string($parameters['query'] ?? null) ? $parameters['query'] : '';
        // @phpstan-ignore theCodingMachineSafe.function
        if (preg_match('/^\s*(?:query|mutation|subscription)\s+([A-Za-z_]\w*)/', $graphql, $named) === 1) {
            return $named[1];
        }

        // @phpstan-ignore theCodingMachineSafe.function
        return preg_match('/\{\s*([A-Za-z_]\w*)/', $graphql, $field) === 1 ? $field[1] : '';
    }

    /** @param array<mixed> $answer */
    #[NoThrow]
    private static function text(array $answer, string $key): string
    {
        return is_string($answer[$key] ?? null) ? $answer[$key] : '';
    }

    /** @param array<mixed> $answer */
    #[NoThrow]
    private static function number(array $answer, string $key): ?int
    {
        return is_numeric($answer[$key] ?? null) ? (int) $answer[$key] : null;
    }
}
