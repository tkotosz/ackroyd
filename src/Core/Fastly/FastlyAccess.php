<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Ackroyd\Core\Error\CloudCallFailed;
use Ackroyd\Core\Error\NoFastly;
use Ackroyd\Core\Error\ToolMissing;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/**
 * An environment's Fastly credentials, read on it over SSH: the variables Adobe Commerce sets on
 * the environments with Fastly (`CONFIG__DEFAULT__SYSTEM__FULL_PAGE_CACHE__FASTLY__FASTLY_*`),
 * else `/mnt/shared/fastly_tokens.txt`. Only the two values come back; they stay in memory.
 */
final readonly class FastlyAccess
{
    private const string VARIABLES = 'CONFIG__DEFAULT__SYSTEM__FULL_PAGE_CACHE__FASTLY__FASTLY_';
    private const string TOKENS_FILE = '/mnt/shared/fastly_tokens.txt';

    #[NoThrow]
    public function __construct(private MagentoCloud $magentoCloud)
    {
    }

    public function credentials(Target $target): FastlyCredentials|NoFastly|CloudCallFailed|ToolMissing
    {
        $printed = $this->magentoCloud->runOn(new Target($target->project, $target->environment), sprintf(
            'printf "VAR_SERVICE_ID=%%s\nVAR_TOKEN=%%s\n" "$%1$sSERVICE_ID" "$%1$sAPI_KEY";'
            . ' [ -r %2$s ] && sed -n "s/^Service ID: */FILE_SERVICE_ID=/p; s/^API Token: */FILE_TOKEN=/p" %2$s;'
            . ' true',
            self::VARIABLES,
            self::TOKENS_FILE,
        ));
        if (!is_string($printed)) {
            return $printed;
        }
        $values = [];
        foreach (explode("\n", $printed) as $line) {
            [$name, $value] = array_pad(explode('=', trim($line), 2), 2, '');
            if ($value !== '' && !isset($values[$name])) {
                $values[$name] = $value;
            }
        }
        $serviceId = $values['VAR_SERVICE_ID'] ?? $values['FILE_SERVICE_ID'] ?? null;
        $token = $values['VAR_TOKEN'] ?? $values['FILE_TOKEN'] ?? null;

        return $serviceId === null || $token === null
            ? new NoFastly($target)
            : new FastlyCredentials($serviceId, $token);
    }
}
