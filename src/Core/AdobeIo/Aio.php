<?php

declare(strict_types=1);

namespace Ackroyd\Core\AdobeIo;

use Ackroyd\Core\Error\AioFailed;
use Ackroyd\Core\Error\NotLoggedIn;
use Ackroyd\Core\Error\ToolMissing;
use Safe\Exceptions\JsonException;
use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;
use Tkotosz\NoThrow\NoThrow;

use function Safe\json_decode;

/**
 * Adobe's `aio` command line, run for what Ackroyd borrows from it: its login (the `cli` IMS
 * context's access token) and its selected organization, project and workspace, both only read:
 * Ackroyd never selects anything. The token is read from `aio`'s configuration while it is valid
 * for 10 more minutes (as `aio` decides); else, while its refresh token is, `aio login --bare
 * --no-open` refreshes it as `aio` does, and stores it in `aio`'s configuration, `aio`'s own. Run
 * without a shell; the binary found on the PATH, or named by `ACKROYD_AIO` (its folder put first
 * on the PATH, where nvm keeps the `node` it runs with).
 */
final readonly class Aio
{
    public const string SETTING = 'ACKROYD_AIO';

    /** how long before it expires `aio` stops using a token */
    private const int MARGIN_MS = 10 * 60 * 1000;

    #[NoThrow]
    public function __construct(
        private string $binary,
        private float $timeout = 60.0,
        private float $refreshTimeout = 30.0,
    ) {
    }

    /** The access token, refreshed by `aio` when it is about to expire; in memory only. */
    public function login(): AdobeLogin|NotLoggedIn|AioFailed|ToolMissing
    {
        $printed = $this->run(['config', 'get', 'ims.contexts.cli', '--json'], $this->timeout);
        if (!is_string($printed)) {
            return $printed;
        }
        if (trim($printed) === '') {
            return new NotLoggedIn('aio has no login');
        }
        $context = self::decoded($printed);
        if ($context === null) {
            return new AioFailed('config get ims.contexts.cli', 0, 'it did not print a JSON object');
        }
        $token = self::valid($context['access_token'] ?? null);
        if ($token !== null) {
            return new AdobeLogin($token);
        }
        if (self::valid($context['refresh_token'] ?? null) === null) {
            return new NotLoggedIn('aio\'s login has expired');
        }
        $refreshed = $this->run(['login', '--bare', '--no-open'], $this->refreshTimeout);
        if ($refreshed instanceof AioFailed) {
            return new NotLoggedIn(trim("aio could not refresh its login. $refreshed->said"));
        }
        if ($refreshed instanceof ToolMissing) {
            return $refreshed;
        }
        $lines = array_values(array_filter(
            array_map(trim(...), explode("\n", $refreshed)),
            static fn (string $line): bool => $line !== '',
        ));
        $token = $lines === [] ? '' : $lines[count($lines) - 1];

        return $token === '' || str_contains($token, ' ')
            ? new AioFailed('login --bare', 0, 'it did not print a token')
            : new AdobeLogin($token);
    }

    /** What `aio` has selected (`aio console … select`), read only. */
    public function selection(): Selection|AioFailed|ToolMissing
    {
        $printed = $this->run(['config', 'get', 'console', '--json'], $this->timeout);
        if (!is_string($printed)) {
            return $printed;
        }
        if (trim($printed) === '') {
            return new Selection();
        }
        $console = self::decoded($printed);
        if ($console === null) {
            return new AioFailed('config get console', 0, 'it did not print a JSON object');
        }

        return new Selection(self::id($console, 'org'), self::id($console, 'project'), self::id($console, 'workspace'));
    }

    /**
     * @param list<string> $arguments
     * @return string|AioFailed|ToolMissing what it printed on its output, or why it failed
     */
    private function run(array $arguments, float $timeout): string|AioFailed|ToolMissing
    {
        $call = implode(' ', array_slice($arguments, 0, 3));
        $folder = str_contains($this->binary, '/') ? dirname($this->binary) : null;
        $path = getenv('PATH');
        $process = new Process(
            [$this->binary, ...$arguments],
            env: $folder === null ? null : ['PATH' => $folder . (is_string($path) ? ":$path" : '')],
            timeout: $timeout,
        );
        try {
            $process->run();
        } catch (ExceptionInterface $failed) {
            return new AioFailed($call, -1, $failed->getMessage());
        }
        $code = (int) $process->getExitCode();
        if ($code === 127 || $code === 126) {
            return new ToolMissing('aio', $this->binary, self::SETTING);
        }
        if ($code !== 0) {
            return new AioFailed($call, $code, self::lastLines($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    /** @return array<mixed>|null */
    private static function decoded(string $printed): ?array
    {
        try {
            $decoded = json_decode($printed, true);
        } catch (JsonException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }

    /** The token, when it is one `aio` still uses: valid for 10 more minutes. */
    #[NoThrow]
    private static function valid(mixed $token): ?string
    {
        if (!is_array($token) || !is_string($token['token'] ?? null) || $token['token'] === '') {
            return null;
        }
        $expiry = $token['expiry'] ?? null;

        return is_numeric($expiry) && (float) $expiry > microtime(true) * 1000 + self::MARGIN_MS
            ? $token['token']
            : null;
    }

    /** @param array<mixed> $console */
    #[NoThrow]
    private static function id(array $console, string $key): ?string
    {
        $id = is_array($console[$key] ?? null) ? ($console[$key]['id'] ?? null) : null;

        return is_string($id) && $id !== '' ? $id : (is_int($id) ? (string) $id : null);
    }

    /** The last lines it said, without `aio`'s update notice (`› Warning: … update available …`). */
    private static function lastLines(string $text): string
    {
        $lines = [];
        foreach (explode("\n", $text) as $line) {
            $line = trim(ltrim(trim($line), '›'));
            if ($line !== '' && !str_contains($line, 'update available') && !str_contains($line, 'npm install -g')) {
                $lines[] = $line;
            }
        }

        return implode("\n", array_slice($lines, -5));
    }
}
