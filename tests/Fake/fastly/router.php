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
// one ACL (svc123's "allowlist"), svc789 whose ACLs can't be listed, svc790 with an ACL whose
// entries can't be read. Any other token is refused and any other path not found, as Fastly
// answers them.

$path = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$query = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
header('Content-Type: application/json');
if (($_SERVER['HTTP_FASTLY_KEY'] ?? '') !== 'made-up-token') {
    http_response_code(401);
    echo '{"msg":"Provided credentials are missing or invalid"}';

    return true;
}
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
