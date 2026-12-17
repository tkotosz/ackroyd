<?php

declare(strict_types=1);

use function Safe\putenv;

require dirname(__DIR__) . '/vendor/autoload.php';

// The tests run on what each of them sets, never on the developer's own settings: every
// ACKROYD_* variable of the shell running them is cleared (the processes they start inherit that),
// except the tests' own (ACKROYD_TEST_*: the MariaDB to run cloud:db:query's script on).
foreach (array_keys(getenv()) as $name) {
    if (str_starts_with($name, 'ACKROYD_') && !str_starts_with($name, 'ACKROYD_TEST_')) {
        putenv($name);
        unset($_ENV[$name], $_SERVER[$name]);
    }
}
