<?php

// RabbitMQ's management API for the tests, run with PHP's built-in server: `/api/whoami` answers
// the made-up login of the fake magento-cloud's relationship, 401 to any other, as RabbitMQ does.

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/api/whoami') {
    http_response_code(404);

    return true;
}
header('Content-Type: application/json');
$authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
if ($authorization !== 'Basic ' . base64_encode('mymagento:made-up-password')) {
    http_response_code(401);
    echo '{"error":"not_authorized","reason":"Login failed"}';

    return true;
}
echo '{"name":"mymagento","tags":["policymaker"],"is_internal_user":true}';

return true;
