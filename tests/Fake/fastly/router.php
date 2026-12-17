<?php

// Fastly's API for the tests, run with PHP's built-in server, for one made-up service (svc123)
// and token: its details (versions 11, 12 active, 13 a draft, listed out of order), version 12's
// generated VCL and snippets (one regular, one dynamic, whose content is read on its own, one
// whose name makes the same file name as another's), a diff, and version 12's ACLs (listed out of
// order, with one that is not an ACL) and their entries, a page at a time as `per_page` and `page`
// ask: "blocklist" (a range, a negated address in it, an IPv6 range, one that is not an entry),
// "allowlist" (one address, its subnet given as a string), "empty", "big" (150 entries) and
// "repeating" (the same 100 entries on every page, as a server ignoring `page` would). More
// services: svc000 with no active version, svc456 whose active version has no ACLs, svc321 with
// one ACL (svc123's "allowlist") whose version 4's VCL checks it, svc789 whose ACLs can't be
// listed, svc790 with an ACL whose entries can't be read. svc123's version 12 serves
// www.example.com and *.shop.example.com. Writes: a URL purged (on one of those domains; its
// VCL refuses /refused with an HTML page), a
// surrogate key and everything purged, an entry added (given back as sent; a comment "refused"
// is refused, "empty" answered without the entry) and one removed (when the ACL has it); each written, as "METHOD path body" ("[soft]" after a soft purge), to the
// file FAKE_FASTLY_LOG names. Any other write is refused with 405. Any other token is refused and
// any other path not found, as Fastly answers them.

$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
header('Content-Type: application/json');
if (($_SERVER['HTTP_FASTLY_KEY'] ?? '') !== 'made-up-token') {
    http_response_code(401);
    echo '{"msg":"Provided credentials are missing or invalid"}';

    return true;
}
$method = $_SERVER['REQUEST_METHOD'];
$vcl = "sub vcl_recv {\n#FASTLY recv\n  return(lookup);\n}\n\nsub vcl_hash {\n  set req.hash += req.url;\n  return(hash);\n}\n";
$answers = [
    '/service/svc123/details' => [
        'name' => 'made-up-service',
        'active_version' => ['number' => 12],
        'versions' => [
            ['number' => 12, 'active' => true, 'locked' => true, 'updated_at' => '2026-12-10T10:00:00Z', 'comment' => ' blocklist '],
            ['number' => 13, 'active' => false, 'locked' => false, 'updated_at' => '2026-12-12T10:00:00Z', 'comment' => ''],
            ['number' => 11, 'active' => false, 'locked' => true, 'updated_at' => '2026-12-01T10:00:00Z', 'comment' => 'older'],
        ],
    ],
    '/service/svc123/version/12/generated_vcl' => ['content' => $vcl],
    '/service/svc123/version/11/generated_vcl' => ['content' => "sub vcl_recv {\n}\n"],
    '/service/svc123/version/12/snippet' => [
        ['id' => 'snip1', 'name' => 'block list', 'dynamic' => '0', 'type' => 'recv', 'priority' => '50',
            'content' => "if (client.ip ~ blocked) { error 403; }\n"],
        ['id' => 'snip2', 'name' => 'rate limit', 'dynamic' => '1', 'type' => 'recv', 'priority' => '100',
            'content' => null],
        ['id' => 'snip3', 'name' => 'block/list', 'dynamic' => '0', 'type' => 'deliver', 'priority' => '10',
            'content' => "# the same file name\n"],
    ],
    '/service/svc123/snippet/snip2' => ['id' => 'snip2', 'content' => "# dynamic, read on its own\n"],
    '/service/svc123/diff/from/11/to/12' => $query === 'format=text'
        ? ['from' => 11, 'to' => 12, 'format' => 'text', 'diff' => "- comment older\n+ comment blocklist\n"]
        : null,
    '/service/svc123/version/12/acl' => [
        ['id' => 'acl-block', 'name' => 'blocklist', 'version' => '12'],
        ['id' => 'acl-rep', 'name' => 'repeating', 'version' => '12'],
        ['id' => 'acl-allow', 'name' => 'allowlist', 'version' => '12'],
        ['id' => 'acl-none', 'version' => '12'],
        ['id' => 'acl-big', 'name' => 'big', 'version' => '12'],
        ['id' => 'acl-empty', 'name' => 'empty', 'version' => '12'],
    ],
    '/service/svc000/details' => ['name' => 'inactive-service', 'active_version' => null, 'versions' => []],
    '/service/svc456/details' => ['name' => 'plain-service', 'active_version' => ['number' => 3], 'versions' => []],
    '/service/svc456/version/3/acl' => [],
    '/service/svc789/details' => ['name' => 'no-acl-list', 'active_version' => ['number' => 5], 'versions' => []],
    '/service/svc790/details' => ['name' => 'no-entries', 'active_version' => ['number' => 6], 'versions' => []],
    '/service/svc790/version/6/acl' => [['id' => 'acl-gone', 'name' => 'gone', 'version' => '6']],
    '/service/svc321/details' => ['name' => 'one-acl', 'active_version' => ['number' => 4], 'versions' => []],
    '/service/svc321/version/4/acl' => [['id' => 'acl-allow', 'name' => 'allowlist', 'version' => '4']],
    '/service/svc321/version/4/generated_vcl' => ['content' => "sub vcl_recv {\n  if (client.ip ~ allowlist) { return(pass); }\n}\n"],
    '/service/svc123/version/12/domain' => [
        ['name' => 'www.example.com', 'version' => 12],
        ['name' => '*.shop.example.com', 'version' => 12],
    ],
];
$entry = static fn (string $id, string $ip, mixed $subnet, string $negated, ?string $comment, string $created, string $updated): array => [
    'id' => $id, 'ip' => $ip, 'subnet' => $subnet, 'negated' => $negated, 'comment' => $comment,
    'created_at' => $created, 'updated_at' => $updated, 'deleted_at' => null, 'service_id' => 'svc123',
];
$entries = [
    'acl-block' => [
        $entry('e4', '2001:db8::', 32, '0', 'IPv6 range', '2026-12-03T10:00:00Z', '2026-12-03T10:00:00Z'),
        $entry('e2', '192.0.2.7', null, '1', ' the office ', '2026-12-02T10:00:00Z', '2026-12-02T10:00:00Z'),
        ['id' => 'e9', 'subnet' => null, 'negated' => '0'],
        $entry('e3', '198.18.0.0', 21, '0', 'benchmark', '2026-12-03T10:00:00Z', '2026-12-05T10:00:00Z'),
        $entry('e1', '192.0.2.0', 24, '0', 'documentation range', '2026-12-01T10:00:00Z', '2026-12-01T10:00:00Z'),
    ],
    'acl-allow' => [$entry('e5', '192.0.2.7', '32', '0', null, '2026-11-01T10:00:00Z', '2026-11-01T10:00:00Z')],
    'acl-empty' => [],
    'acl-big' => array_map(
        static fn (int $i): array => $entry("big$i", "198.51.100.$i", null, '0', "big $i", '2026-10-01T10:00:00Z', '2026-10-01T10:00:00Z'),
        range(0, 149),
    ),
    'acl-rep' => array_map(
        static fn (int $i): array => $entry("rep$i", "203.0.113.$i", null, '0', '', '2026-10-01T10:00:00Z', '2026-10-01T10:00:00Z'),
        range(0, 99),
    ),
];
if ($method !== 'GET') {
    $body = (string) file_get_contents('php://input');
    if (getenv('FAKE_FASTLY_LOG')) {
        file_put_contents((string) getenv('FAKE_FASTLY_LOG'), trim("$method {$_SERVER['REQUEST_URI']} $body") . (($_SERVER['HTTP_FASTLY_SOFT_PURGE'] ?? '') === '1' ? ' [soft]' : '') . "\n", FILE_APPEND);
    }
    parse_str($body, $form);
    $ok = static function (array $answer): bool {
        echo json_encode($answer);

        return true;
    };
    if ($method === 'POST' && $path === '/purge/www.example.com/refused') {
        http_response_code(403);
        header('Content-Type: text/html');
        echo "<!DOCTYPE HTML>\n<HTML><HEAD>\n<TITLE>Error</TITLE>\n</HEAD><BODY>\n403 Forbidden.\n</BODY></HTML>\n";

        return true;
    }
    if ($method === 'POST' && preg_match('#^/purge/(?:www\.example\.com|[a-z]+\.shop\.example\.com)/#', $path) === 1) {
        return $ok(['status' => 'ok', 'id' => 'purge-url-1']);
    }
    if ($method === 'POST' && str_starts_with($path, '/service/svc123/purge/')) {
        return $ok(['status' => 'ok', 'id' => 'purge-key-1']);
    }
    if ($method === 'POST' && $path === '/service/svc123/purge_all') {
        return $ok(['status' => 'ok']);
    }
    if ($method === 'POST' && preg_match('#^/service/svc(?:123|321)/acl/([^/]+)/entry$#', $path, $matched) === 1 && isset($entries[$matched[1]])) {
        if (($form['comment'] ?? '') === 'empty') {
            return $ok([]);
        }
        if (($form['comment'] ?? '') === 'refused') {
            http_response_code(400);
            echo '{"msg":"Bad request","detail":"Invalid value for ip"}';

            return true;
        }

        return $ok([
            'id' => 'new-entry', 'ip' => $form['ip'] ?? '', 'subnet' => isset($form['subnet']) ? (int) $form['subnet'] : null,
            'negated' => (string) ($form['negated'] ?? '0'), 'comment' => $form['comment'] ?? '',
            'created_at' => '2026-12-17T10:00:00Z', 'updated_at' => '2026-12-17T10:00:00Z', 'service_id' => 'svc123',
        ]);
    }
    if ($method === 'DELETE' && preg_match('#^/service/svc(?:123|321)/acl/([^/]+)/entry/([^/]+)$#', $path, $matched) === 1
        && in_array($matched[2], array_column($entries[$matched[1]] ?? [], 'id'), true)) {
        return $ok(['status' => 'ok']);
    }
    http_response_code(405);
    echo '{"msg":"Method not allowed","detail":"' . $method . ' ' . $path . '"}';

    return true;
}
if (preg_match('#^/service/svc(?:123|321)/acl/([^/]+)/entries$#', $path, $matched) === 1 && isset($entries[$matched[1]])) {
    parse_str($query, $asked);
    $perPage = (int) ($asked['per_page'] ?? 100);
    $page = $matched[1] === 'acl-rep' ? 1 : (int) ($asked['page'] ?? 1);
    $answers[$path] = array_slice($entries[$matched[1]], ($page - 1) * $perPage, $perPage);
}
if (!isset($answers[$path])) {
    http_response_code(404);
    echo '{"msg":"Record not found","detail":"Couldn\'t find ' . $path . '"}';

    return true;
}
echo json_encode($answers[$path]);

return true;
