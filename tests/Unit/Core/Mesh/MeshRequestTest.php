<?php

declare(strict_types=1);

namespace Ackroyd\Tests\Unit\Core\Mesh;

use Ackroyd\Core\Mesh\MeshError;
use Ackroyd\Core\Mesh\MeshRequest;
use Ackroyd\Core\Mesh\RequestLog;
use Ackroyd\Core\Mesh\SourceCall;
use Ackroyd\Tests\Folders;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Safe\file_get_contents;

/**
 * A request's log read as the mesh writes it (shaped as real ones, made up): its calls to the
 * sources each once, its errors said short, its operation, and whether it may have failed.
 */
final class MeshRequestTest extends TestCase
{
    public function testTheCallsAreReadEachOnceTheirTimeFromTheirTimestampsWhenNotGiven(): void
    {
        $log = RequestLog::read(self::logs(), '[]');

        self::assertEquals([
            new SourceCall('Commerce', 'Commerce_categoryList', 503, 30012, 'req-0002', null),
            new SourceCall('AEM', 'AEM_locations', 200, 95, 'req-0003', 'origin-1'),
        ], $log->calls);
        self::assertEquals([$log->calls[0]], $log->failedCalls());
        self::assertTrue($log->readable);
    }

    public function testAFastlyErrorPageIsSaidByItsTitleNodeAndXid(): void
    {
        self::assertEquals(
            [new MeshError('503 backend read error (HTML)', 'cache-xyz-made0000001-XYZ', '123456789')],
            RequestLog::read(self::logs(), '[]')->errors,
        );
    }

    /** @return iterable<string, array{string, string}> */
    public static function errors(): iterable
    {
        yield 'a rate limit' => [
            "\x1b[31mGraphQLError: Request limit exceeded, retry later\x1b[0m",
            '429 Request limit exceeded',
        ];
        yield 'the first line of a message' => [
            "GraphQLError: Cannot query field \\\"x\\\" on type \\\"Query\\\".\n    at index.js:1:2",
            'Cannot query field "x" on type "Query".',
        ];
        yield 'a long message, cut at a character' => [
            'GraphQLError: ' . str_repeat('é', 150),
            str_repeat('é', 140) . '…',
        ];
        yield 'an unexpected response without GraphQLError' => [
            'Unexpected response: "oops"',
            'Unexpected response: "oops"',
        ];
    }

    #[DataProvider('errors')]
    public function testAnErrorIsSaidShort(string $text, string $said): void
    {
        self::assertSame($said, MeshError::from($text)->message);
    }

    public function testExceptionsAreErrorsToo(): void
    {
        $log = RequestLog::read('[]', "['TypeError: x is undefined', {'message': 'Timed out'}, {'code': 1}]");

        self::assertSame(
            ['TypeError: x is undefined', 'Timed out', '{"code":1}'],
            array_map(static fn (MeshError $error): string => $error->message, $log->errors),
        );
    }

    public function testALogThatIsNoLiteralIsUnreadable(): void
    {
        self::assertEquals(new RequestLog([], [], false), RequestLog::read('[{broken', '[]'));
        self::assertFalse(RequestLog::read('[]', 'nope')->readable);
    }

    public function testARowIsReadByItsColumns(): void
    {
        self::assertEquals(
            new MeshRequest('ray1', 1797400000000, 'GET', 'https://mesh.example/', 503, 'ok', 'error', '[]', "['e']"),
            MeshRequest::fromRow(
                ['1797400000000', "['e']", '[]', 'ok', 'mesh', 'ray1', 'https://mesh.example/', 'GET', '503', 'error'],
            ),
        );
        self::assertNull(MeshRequest::fromRow(['1797400000000', '[]']));
        self::assertNull(MeshRequest::fromRow([null]));
    }

    /** @return iterable<string, array{string, string}> */
    public static function operations(): iterable
    {
        yield 'its name' => ['https://mesh.example/?operationName=Cart&query=query%20Other%7Ba%7D', 'Cart'];
        yield 'the query\'s name' => ['https://mesh.example/?query=mutation%20SignIn(%24e%3AString)%7Bx%7D', 'SignIn'];
        yield 'the query\'s first field' => [
            'https://mesh.example/?query=query(%24k%3AString!)%7BCommerce_menu%3Amenu%7Bid%7D%7D',
            'Commerce_menu',
        ];
        yield 'no query' => ['https://mesh.example/graphql', ''];
        yield 'no URL' => ['', ''];
    }

    #[DataProvider('operations')]
    public function testTheOperationIsTakenFromTheUrl(string $url, string $operation): void
    {
        self::assertSame($operation, new MeshRequest('r', 0, 'GET', $url, 200, 'ok', 'debug')->operation());
    }

    /** @return iterable<string, array{MeshRequest, bool}> */
    public static function mayHaveFailed(): iterable
    {
        $request = static fn (
            ?int $status,
            string $outcome = 'ok',
            string $logs = '[]',
            string $exceptions = '[]',
        ): MeshRequest => new MeshRequest('r', 0, 'GET', '', $status, $outcome, 'debug', $logs, $exceptions);

        yield 'a success' => [$request(200, logs: "[{'Message': ['HTTP Details: ', '[{\"status\": 200}]']}]"), false];
        yield 'no status' => [$request(null), false];
        yield 'a 4xx' => [$request(429), true];
        yield 'an outcome not ok' => [$request(200, 'exception'), true];
        yield 'an exception' => [$request(200, exceptions: "['boom']"), true];
        yield 'a GraphQL error' => [$request(200, logs: "['GraphQLError: x']"), true];
        yield 'a source\'s 5xx' => [$request(200, logs: "[{'Message': ['HTTP', '[{\"status\": 503}]']}]"), true];
        yield 'a source\'s 4xx, its quotes escaped' => [$request(200, logs: "[\"[{\\\"status\\\": 401}]\"]"), true];
    }

    #[DataProvider('mayHaveFailed')]
    public function testOnlyARequestThatMayHaveFailedHasItsLogRead(MeshRequest $request, bool $mayHave): void
    {
        self::assertSame($mayHave, $request->mayHaveFailed());
    }

    /**
     * A request's Logs column, as a log file holds it (shaped as a real one, made up): a Python
     * literal, the JSON of its source calls and Fastly's error page in its strings.
     */
    private static function logs(): string
    {
        return trim(file_get_contents(Folders::fake('adobe/request-logs.txt')));
    }
}
