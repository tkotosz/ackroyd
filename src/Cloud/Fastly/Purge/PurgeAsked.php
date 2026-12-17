<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\Purge;

use Ackroyd\Core\Target;
use Tkotosz\NoThrow\NoThrow;

/** What is purged (a URL, a surrogate key, or everything), and on which environment. */
final readonly class PurgeAsked
{
    public const string URL = 'url';
    public const string KEY = 'key';
    public const string ALL = 'all';

    /**
     * @param self::URL|self::KEY|self::ALL $kind
     * @param string $value the URL or the key; '' for everything
     */
    #[NoThrow]
    public function __construct(
        public PurgeFastlyInput $input,
        public Target $target,
        public string $kind,
        public string $value = '',
    ) {
    }

    /** `https://?/page`, `surrogate key cat_p_12`, `everything` */
    #[NoThrow]
    public function what(): string
    {
        return match ($this->kind) {
            self::URL => $this->value,
            self::KEY => "surrogate key $this->value",
            default => 'everything',
        };
    }
}
