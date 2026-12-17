<?php

// Adobe's Developer Console API and API Mesh's admin API for the tests, run with PHP's built-in
// server, with made-up answers. One token is taken ("made-up-token"); any other is refused, as
// both APIs answer it. The Console wants `Accept: application/json` (without it the real one
// answers 500 with no body). Organizations: "Made Up Org" (111111, with three projects: "Made Up
// API Mesh" named AppBuilder, "Menu API" and "Menu Management") and "Other Org". The mesh
// project's workspaces: Production and Stage with a mesh, NoMesh without one, Broken whose mesh
// can't be read, Gone whose log files can't be downloaded. Stage's mesh: two recent requests, one
// of them readable by its RayID; its logs of any time (the times checked as the API checks them)
// are two files of the same made-up requests of 2026-12-16 05:46 UTC (and one a day older, past a
// file's end), downloaded from here with their own signature and no token (one sent is refused,
// as S3 refuses a second way to log in). Menu API's workspaces hold I/O Runtime namespaces, their
// logins in the workspace's details (`.../download`): Development (made-up-dev), Busy (1100
// successful activations of 60 actions), WrongLogin (a login Runtime refuses), NoLogin (a namespace
// without its login), NoRuntime (none). I/O Runtime's API is served under /runtime, with Basic
// auth: Development's actions (a package `menu` of four, `cron/cleanup` and `helloWorld`, outside
// a package) and 59 activations, newest first from 2026-12-16 05:46:40 UTC (55 of menu/get-menus
// a minute apart, an application error of menu/menu-data and a developer error of menu/menu-copy
// among them, cron/cleanup a day older, then an internal error of it with no error said);
// filtered by action (its path only), time (both ends included) and skipped as the API does; 50
// at most at a time (more is refused).

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
parse_str((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY), $query);
$header = static fn (string $name): string => $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $name))] ?? '';
$answer = static function (int $status, mixed $body): bool {
    http_response_code($status);
    header('Content-Type: application/json');
    echo is_string($body) ? $body : json_encode($body);

    return true;
};

// a Python literal, as the mesh writes a request's logs (Python's repr)
$py = static function (mixed $value) use (&$py): string {
    return match (true) {
        is_array($value) && array_is_list($value) => '[' . implode(', ', array_map($py, $value)) . ']',
        is_array($value) => '{' . implode(', ', array_map(
            static fn (string $key): string => $py($key) . ': ' . $py($value[$key]),
            array_keys($value),
        )) . '}',
        is_string($value) => "'" . strtr($value, ['\\' => '\\\\', "'" => "\\'", "\n" => '\n', "\x1b" => '\x1b']) . "'",
        $value === null => 'None',
        is_bool($value) => $value ? 'True' : 'False',
        default => (string) $value,
    };
};
$debug = static fn (string $text): array => ['Level' => 'debug', 'Message' => ["\x1b[35mDEBUG\x1b[0m", $text], 'TimestampMs' => 1797400000000];
$details = static fn (string $field, ?int $status, int $ms, string $requestId, ?string $platform): array => [
    'Level' => 'log',
    'Message' => ['HTTP Details: ', json_encode([[
        'sourceName' => 'Commerce',
        'path' => ['typename' => 'Query', 'key' => $field],
        'request' => ['timestamp' => 1797400000000, 'url' => 'https://commerce.example/graphql?query=made-up', 'method' => 'GET',
            'headers' => ['authorization' => 'Bearer made-up-customer-token', 'x-request-id' => $requestId]],
        'response' => ['timestamp' => 1797400000000 + $ms, 'status' => $status, 'statusText' => 'made up', 'cookies' => [],
            'headers' => $platform === null ? ['content-type' => 'text/html'] : ['content-type' => 'application/json', 'x-platform-server' => $platform]],
        'responseTime' => $ms,
    ]], JSON_PRETTY_PRINT)],
    'TimestampMs' => 1797400000000,
];
$graphQlError = static fn (string $what): array => [
    'Level' => 'log',
    'Message' => ["💥 \x1b[1m🕸️  Mesh\x1b[0m \x1b[31mGraphQLError: $what\n    at createGraphQLError (index.js:1:2)\x1b[0m"],
    'TimestampMs' => 1797400000000,
];
$fastlyPage = 'Unexpected response: "\n<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<html>\n  <head>\n    <title>503 backend read error</title>\n'
    . '  </head>\n  <body>\n    <p>Details: cache-xyz-made0000001-XYZ 1797400000 123456789</p>\n  </body>\n</html>\n"';
$row = static fn (int $time, array $logs, string $ray, string $url, string $method, int $status, string $level = 'debug'): array => [
    (string) $time, '[]', $py($logs), 'ok', 'mesh-stage', $ray, $url, $method, (string) $status, $level,
];
$mesh = 'https://edge-graph.example/api/mesh-stage/graphql';
$requests = [
    'ok' => $row(1797400001000, [$debug('Parsing request'), $details('Commerce_menu', 200, 120, 'req-0001', 'origin-1')],
        'bbbb000000000001', "$mesh?operationName=Menu&query=query%20Menu%7Bmenu%7D", 'GET', 200),
    'fastly' => $row(1797400002000, [$debug('Parsing request'), $details('Commerce_categoryList', 503, 30012, 'req-0002', null), $graphQlError($fastlyPage)],
        'bbbb000000000002', "$mesh?query=query(%24id%3AInt)%7BCommerce_categoryList%3AcategoryList%7Bid%7D%7D&variables=%7B%22id%22%3A1%7D", 'GET', 500, 'error'),
    'unauthorized' => $row(1797400003000, [$details('Commerce_generateCustomerToken', 401, 286, 'req-0003', 'origin-2')],
        'bbbb000000000003', "$mesh?operationName=SignIn", 'GET', 200),
    'limited' => $row(1797400004000, [$graphQlError('Request limit exceeded')], 'bbbb000000000004', $mesh, 'POST', 429, 'error'),
    'options' => $row(1797400005000, [], 'bbbb000000000005', $mesh, 'OPTIONS', 204),
    // a day before the others: past the end of a file, outside the time asked for
    'early' => $row(1797300000000, [], 'bbbb000000000006', $mesh, 'GET', 500, 'error'),
];
$csv = static function (array $rows): string {
    $stream = fopen('php://memory', 'r+');
    foreach ($rows as $row) {
        fputcsv($stream, $row, ',', '"', '');
    }
    rewind($stream);

    return (string) stream_get_contents($stream);
};
$repeated = [];
foreach ([60000, 50100, 80100] as $i => $duration) {
    $repeated[] = $row(1797393600000 + $i * 1000, [
        $details('menu', 500, $duration, "req-$i", $i === 1 ? 'origin' : null),
        $graphQlError('Down'),
        $graphQlError($fastlyPage),
        $graphQlError(str_replace('123456789', '987654321', $fastlyPage)),
    ], "repeat-$i", "$mesh?operationName=Menu", 'GET', 200);
}
$broken = $row(1797393660000, [], 'broken', $mesh, 'GET', 500);
$broken[2] = '[';
$files = [
    // the mesh logs each request twice
    'one.csv' => $csv([$requests['early'], $requests['ok'], $requests['ok'], $requests['fastly'], $requests['fastly'], ...$repeated, $broken]),
    'two.csv' => $csv([$requests['unauthorized'], $requests['limited'], $requests['unauthorized'], $requests['options'], $requests['limited'], $requests['options']]),
];

if ($path === '/long') {
    return $answer(500, '  ' . str_repeat('x', 220));
}
if ($path === '/forbidden') {
    return $answer(403, ['message' => '', 'reason' => 'Denied']);
}
if (preg_match('#^/files/([a-z]+\.csv)$#', $path, $file) === 1) {
    if ($header('authorization') !== '') {
        return $answer(400, 'Only one auth mechanism allowed');
    }
    if (($query['X-Amz-Signature'] ?? '') !== 'made-up-signature' || !isset($files[$file[1]])) {
        return $answer(403, 'AccessDenied: Request has expired');
    }
    header('Content-Type: binary/octet-stream');
    echo $files[$file[1]];

    return true;
}
if (str_starts_with($path, '/runtime/api/v1/namespaces/')) {
    $logins = ['made-up-dev' => 'made-up-user:made-up-key', 'made-up-busy' => 'made-up-user:busy-key'];
    $parts = explode('/', substr($path, strlen('/runtime/api/v1/namespaces/')));
    $namespace = array_shift($parts);
    $login = ($_SERVER['PHP_AUTH_USER'] ?? '') . ':' . ($_SERVER['PHP_AUTH_PW'] ?? '');
    if (($logins[$namespace] ?? null) !== $login) {
        return $answer(401, ['error' => 'The supplied authentication is invalid', 'code' => 'made-up']);
    }
    $limit = (int) ($query['limit'] ?? 30);
    $skip = (int) ($query['skip'] ?? 0);
    if ($limit > 50) {
        return $answer(400, ['error' => 'The value \'' . $limit . '\' is not in the range of 0 to 50 for \'limit\'.', 'code' => 'made-up']);
    }
    $t0 = 1797400000000;
    $activation = static fn (string $id, string $action, int $start, int $status, int $duration): array => [
        'activationId' => $id, 'name' => basename($action), 'namespace' => $namespace, 'start' => $start,
        'end' => $start + $duration, 'duration' => $duration, 'statusCode' => $status, 'version' => '0.0.1',
        'annotations' => [['key' => 'kind', 'value' => 'nodejs:22'], ['key' => 'path', 'value' => "$namespace/$action"]],
        'publish' => false, 'subject' => 'made-up-user',
    ];
    $activations = [];
    if ($namespace === 'made-up-busy') {
        for ($i = 0; $i < 1100; ++$i) {
            $activations[] = $activation("busy-$i", 'busy/ping', $t0 - $i * 1000, 0, 5);
        }
    } else {
        for ($i = 0; $i < 55; ++$i) {
            $activations[] = $activation("ok-$i", 'menu/get-menus', $t0 - $i * 60000, 0, 100 + $i);
        }
        $activations[] = $activation('app-error', 'menu/menu-data', $t0 - 30001, 1, 40);
        $activations[] = $activation('developer-error', 'menu/menu-copy', $t0 - 3000000, 2, 60000);
        $activations[] = $activation('cron', 'cron/cleanup', $t0 - 86400000, 0, 2000);
        $activations[] = $activation('internal-error', 'cron/cleanup', $t0 - 90000000, 3, 0);
    }
    usort($activations, static fn (array $a, array $b): int => $b['start'] <=> $a['start']);
    if ($parts === ['actions']) {
        $actions = [];
        $paths = $namespace === 'made-up-busy'
            ? ['busy/ping', ...array_map(static fn (int $i): string => "busy/ping-$i", range(1, 59))]
            : ['menu/get-menus', 'menu/get-menus-v2', 'menu/menu-data', 'menu/menu-copy', 'cron/cleanup', 'helloWorld'];
        foreach ($paths as $action) {
            $actions[] = [
                'name' => basename($action),
                'namespace' => str_contains($action, '/') ? "$namespace/" . dirname($action) : $namespace,
                'version' => '0.0.1', 'publish' => false, 'annotations' => [],
            ];
        }

        return $answer(200, array_slice($actions, $skip, $limit));
    }
    if ($parts === ['activations']) {
        $listed = array_values(array_filter($activations, static fn (array $one): bool =>
            (!isset($query['name']) || "{$one['annotations'][1]['value']}" === "$namespace/{$query['name']}")
            && (!isset($query['since']) || $one['start'] >= (int) $query['since'])
            && (!isset($query['upto']) || $one['start'] <= (int) $query['upto'])));

        return $answer(200, array_slice($listed, $skip, $limit));
    }
    $found = array_values(array_filter($activations, static fn (array $one): bool => $one['activationId'] === ($parts[1] ?? '')));
    if ($parts[0] !== 'activations' || $found === [] || count($parts) > 3) {
        return $answer(404, ['error' => 'The requested resource does not exist.', 'code' => 'made-up']);
    }
    $one = $found[0];
    $time = static fn (int $ms): string => gmdate('Y-m-d\\TH:i:s', intdiv($ms, 1000)) . sprintf('.%03dZ', $ms % 1000);
    if (($parts[2] ?? null) === 'logs') {
        return $answer(200, ['logs' => match ($one['activationId']) {
            // an entry of several lines (a stack trace); what is not a line is left out
            'app-error' => [$time($one['start'] + 10) . " stderr: Menu not found for location 42\n    at menu (index.js:1:2)\n", null],
            'developer-error' => [],
            default => [
                $time($one['start'] + 5) . " stdout: reading menus ({$one['activationId']})",
                $time($one['start'] + 90) . ' stdout: 12 menus read',
            ],
        }]);
    }

    return $answer(200, [...$one, 'logs' => [], 'response' => [
        'status' => $one['statusCode'] === 0 ? 'success' : ($one['statusCode'] === 1 ? 'application error' : 'action developer error'),
        'statusCode' => 0,
        'success' => $one['statusCode'] === 0,
        'result' => match ($one['activationId']) {
            'app-error' => ['error' => 'Menu not found'],
            'developer-error' => ['error' => ['message' => 'menu/menu-copy exceeded its time limit of 60000 ms.']],
            'internal-error' => [],
            default => ['statusCode' => 200, 'body' => ['menus' => []]],
        },
    ]]);
}
if ($header('authorization') !== 'Bearer made-up-token') {
    return $answer(401, ['error_code' => '401013', 'message' => 'Oauth token is not valid']);
}

if (str_starts_with($path, '/console/')) {
    if ($header('x-api-key') !== 'aio-cli-console-auth') {
        return $answer(403, ['error_code' => '403003', 'message' => 'Api Key is invalid']);
    }
    if (!str_contains($header('accept'), 'application/json')) {
        return $answer(500, '');
    }
    $console = [
        '/console/organizations' => [
            null, [], ['id' => 222222, 'code' => 'DEF456@AdobeOrg', 'name' => 'Other Org', 'type' => 'entp'],
            ['id' => '111111', 'code' => 'ABC123@AdobeOrg', 'name' => 'Made Up Org', 'type' => 'entp'],
        ],
        '/console/organizations/111111/projects' => [
            ['id' => '1001', 'name' => 'AppBuilder', 'title' => 'Made Up API Mesh', 'org_id' => '111111'],
            ['id' => '1002', 'name' => 'MenuApi', 'title' => 'Menu API', 'org_id' => '111111'],
            ['id' => '1003', 'name' => 'MenuManagement', 'title' => 'Menu Management', 'org_id' => '111111'],
        ],
        '/console/organizations/222222/projects' => [],
        '/console/organizations/111111/projects/1001/workspaces' => [
            ['id' => '2001', 'name' => 'Production', 'title' => 'Production'],
            ['id' => '2002', 'name' => 'Stage', 'title' => 'Stage'],
            ['id' => '2003', 'name' => 'NoMesh', 'title' => 'NoMesh'],
            ['id' => '2004', 'name' => 'Broken', 'title' => 'Broken'],
            ['id' => '2005', 'name' => 'Gone', 'title' => 'Gone'],
        ],
        '/console/organizations/111111/projects/1002/workspaces' => [
            ['id' => '3001', 'name' => 'Development', 'title' => 'Development'],
            ['id' => '3002', 'name' => 'Busy', 'title' => 'Busy'],
            ['id' => '3003', 'name' => 'WrongLogin', 'title' => 'WrongLogin'],
            ['id' => '3004', 'name' => 'NoRuntime', 'title' => 'NoRuntime'],
            ['id' => '3006', 'name' => 'Incomplete', 'title' => 'Incomplete'],
            ['id' => '3005', 'name' => 'NoLogin', 'title' => 'NoLogin'],
        ],
    ];
    $runtimes = [
        '3001' => ['name' => 'made-up-dev', 'auth' => 'made-up-user:made-up-key'],
        '3002' => ['name' => 'made-up-busy', 'auth' => 'made-up-user:busy-key'],
        '3003' => ['name' => 'made-up-dev', 'auth' => 'made-up-user:an-old-key'],
        '3005' => ['name' => 'made-up-dev', 'auth' => ''],
    ];
    if (preg_match('#^/console/organizations/111111/projects/(\d+)/workspaces/(\d+)/download$#', $path, $asked) === 1) {
        if ($asked[2] === '3006') {
            return $answer(200, '{"project":{"workspace":{"details":{"runtime":{"namespaces":[{"auth":"fake:private-key"');
        }
        $namespaces = $asked[1] === '1002' && isset($runtimes[$asked[2]]) ? [$runtimes[$asked[2]]] : [];

        return $answer(200, ['project' => ['id' => $asked[1], 'workspace' => ['id' => $asked[2], 'details' => [
            'credentials' => [], 'services' => [], 'runtime' => ['namespaces' => $namespaces],
        ]]]]);
    }

    return isset($console[$path])
        ? $answer(200, $console[$path])
        : $answer(404, ['code' => 404, 'message' => "Not found: $path"]);
}

if (!str_starts_with($path, '/api-admin/') || $header('x-api-key') !== 'adobe-graph-prod') {
    return $answer(403, ['message' => 'Invalid API key']);
}
$workspace = '/api-admin/organizations/ABC123@AdobeOrg/projects/1001/workspaces/';
$meshes = ['2001' => 'mesh-production', '2002' => 'mesh-stage', '2005' => 'mesh-gone'];
if (preg_match('#^' . preg_quote($workspace, '#') . '(\d+)/mesh$#', $path, $asked) === 1) {
    if ($asked[1] === '2004') {
        return $answer(500, ['statusCode' => 500, 'message' => 'Internal error. RequestId: made-up']);
    }
    if ($asked[1] === '2002' && $header('workspacename') !== 'Stage') {
        return $answer(400, ['message' => 'Wrong workspace']);
    }
    if ($asked[1] === '2006') {
        return $answer(200, ['meshId' => '']);
    }
    if ($header('workspacename') === '') {
        return $answer(400, ['statusCode' => 400, 'message' => 'workspaceName header is required']);
    }

    return isset($meshes[$asked[1]])
        ? $answer(200, ['meshId' => $meshes[$asked[1]], 'meshStatus' => 'success', 'meshConfig' => ['sources' => []]])
        : $answer(404, ['statusCode' => 404, 'message' => 'The MeshId is not in the selected workspace. RequestId: made-up']);
}
if (preg_match('#^' . preg_quote($workspace, '#') . '(\d+)/meshes/([a-z-]+)/logs(?:/(.+))?$#', $path, $asked) !== 1
    || ($meshes[$asked[1]] ?? null) !== $asked[2]) {
    return $answer(404, ['statusCode' => 404, 'message' => "Not found: $path"]);
}
$what = $asked[3] ?? '';
if ($asked[2] === 'mesh-production' && $what === 'list') {
    return $answer(200, [[], ['rayId' => 'partial'], ['rayId' => 'full', 'timestamp' => '123', 'responseStatus' => '201']]);
}
if ($asked[2] === 'mesh-production' && $what === '') {
    return $answer(200, ['presignedUrls' => [[], ['url' => 'one'], ['url' => 'two', 'key' => 'file', 'size' => '45']]]);
}
if ($what === 'success' || $what === 'mixed') {
    $calls = [$details('menu', 200, 15, 'req-ok', 'origin')];
    if ($what === 'mixed') {
        $calls[] = $details('login', 400, 16, 'req-bad', 'origin');
    }
    return $answer(200, ['rayId' => 'original', 'logs' => $py($calls)]);
}
if ($what === 'list') {
    return $answer(200, [
        ['rayId' => 'aaaa000000000001', 'timestamp' => 1797400000000, 'responseStatus' => 200, 'level' => 'debug'],
        ['rayId' => 'aaaa000000000002', 'timestamp' => 1797400060000, 'responseStatus' => 500, 'level' => 'error'],
    ]);
}
if ($what === 'aaaa000000000002') {
    [$time, $exceptions, $logs, $outcome, $meshId, , $url, $method, $status, $level] = $requests['fastly'];

    return $answer(200, [
        'eventTimestampMs' => (int) $time, 'exceptions' => $exceptions, 'logs' => $logs, 'outcome' => $outcome,
        'meshId' => $meshId, 'rayId' => 'aaaa000000000002', 'url' => $url, 'requestMethod' => $method,
        'responseStatus' => (int) $status, 'level' => $level,
    ]);
}
if ($what !== '') {
    return $answer(404, ['statusCode' => 404, 'message' => "No logs found for mesh: {$asked[2]} with rayId: $what. RequestId: made-up"]);
}
foreach (['startDateTime', 'endDateTime'] as $time) {
    if (preg_match('/^\d{8}T\d{6}$/', $query[$time] ?? '') !== 1) {
        return $answer(400, ['statusCode' => 400, 'code' => 'FST_ERR_VALIDATION', 'message' => "querystring/$time must match pattern \"^[0-9]{8}T[0-9]{6}$\""]);
    }
}
$signature = $asked[2] === 'mesh-gone' ? 'an-expired-one' : 'made-up-signature';
$here = "http://127.0.0.1:{$_SERVER['SERVER_PORT']}/files";

return $answer(200, [
    'presignedUrls' => [
        ['key' => "{$asked[2]}/one.csv", 'url' => "$here/one.csv?X-Amz-Signature=$signature", 'size' => strlen($files['one.csv'])],
        ['key' => "{$asked[2]}/two.csv", 'url' => "$here/two.csv?X-Amz-Signature=$signature", 'size' => strlen($files['two.csv'])],
    ],
    'totalSize' => strlen($files['one.csv']) + strlen($files['two.csv']),
]);
