<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyAcls;
use Tkotosz\NoThrow\NoThrow;

/** Each ACL's entries, every page of them (FastlyAcls). */
final readonly class ReadEntries
{
    #[NoThrow]
    public function __construct(private FastlyAcls $acls)
    {
    }

    public function __invoke(FoundAcls $found): AclEntries|FastlyFailed
    {
        $entries = [];
        foreach ($found->acls as $acl) {
            $read = $this->acls->entries($found->service->credentials, $acl);
            if ($read instanceof FastlyFailed) {
                return $read;
            }
            $entries[$acl->name] = $read;
        }

        return new AclEntries($found, $entries);
    }
}
