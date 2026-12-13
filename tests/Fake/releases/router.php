<?php

// A release server for the tests, run with PHP's built-in server: like GitHub's API, it refuses a
// request without a User-Agent; the phar is reached through a redirect, as GitHub's assets are.

$agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
if ($agent !== 'ackroyd') {
    http_response_code(403);
    echo 'Request forbidden by administrative rules. Please make sure your request has a User-Agent header.';

    return true;
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/download/ackroyd.phar') {
    header('Location: /files/ackroyd.phar', true, 302);

    return true;
}
$file = getenv('RELEASE_FOLDER') . '/' . basename((string) $path);
if (!is_file($file)) {
    http_response_code(404);

    return true;
}
readfile($file);

return true;
