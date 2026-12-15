<?php

// Fastly's API for the tests, run with PHP's built-in server, for one made-up service (svc123)
// and token: its details (versions 11, 12 active, 13 a draft, listed out of order), version 12's
// generated VCL and snippets (one regular, one dynamic, whose content is read on its own, one
// whose name makes the same file name as another's), and a diff. Any other
// token is refused and any other path not found, as Fastly answers them.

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
];
if (!isset($answers[$path])) {
    http_response_code(404);
    echo '{"msg":"Record not found","detail":"Couldn\'t find ' . $path . '"}';

    return true;
}
echo json_encode($answers[$path]);

return true;
