<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Error\NoSuchAcl;
use Ackroyd\Core\Fastly\ActiveAcls;
use Ackroyd\Core\Fastly\FastlyAcls;
use Tkotosz\NoThrow\NoThrow;

/** The active version's ACLs, by name: all of them, or the one named. */
final readonly class FindAcl
{
    #[NoThrow]
    public function __construct(private FastlyAcls $acls)
    {
    }

    public function __invoke(AclService $service): FoundAcls|FastlyFailed|NoSuchAcl
    {
        $active = $this->acls->active($service->credentials, $service->request->input->acl);

        return $active instanceof ActiveAcls ? new FoundAcls($service, $active->version, $active->acls) : $active;
    }
}
