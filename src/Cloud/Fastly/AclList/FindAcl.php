<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Tkotosz\NoThrow\NoThrow;

/**
 * The active version's ACLs, by name: all of them, or the one named. ACLs belong to a version;
 * their entries don't (a change to one is live at once, without a new version).
 */
final readonly class FindAcl
{
    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(AclService $service): FoundAcls|FastlyFailed|NoSuchAcl
    {
        $details = $this->api->get($service->credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        $active = $details['active_version'] ?? null;
        $version = is_array($active) && is_int($active['number'] ?? null) ? $active['number'] : null;
        if ($version === null) {
            return new NoSuchAcl('The service has no active version, so no ACL is in use.');
        }
        $listed = $this->api->get($service->credentials, "/version/$version/acl");
        if ($listed instanceof FastlyFailed) {
            return $listed;
        }
        $acls = [];
        foreach ($listed as $acl) {
            if (is_array($acl) && is_string($acl['id'] ?? null) && is_string($acl['name'] ?? null)) {
                $acls[] = new Acl($acl['id'], $acl['name']);
            }
        }
        usort($acls, static fn (Acl $a, Acl $b): int => strcmp($a->name, $b->name));
        $name = $service->request->input->acl;
        if ($name === null) {
            return new FoundAcls($service, $version, $acls);
        }
        $named = array_values(array_filter($acls, static fn (Acl $acl): bool => $acl->name === $name));
        if ($named !== []) {
            return new FoundAcls($service, $version, $named);
        }

        return new NoSuchAcl($acls === []
            ? "Version $version (active) has no ACLs."
            : "Version $version (active) has no ACL $name; its ACLs: "
                . implode(', ', array_map(static fn (Acl $acl): string => $acl->name, $acls)) . '.');
    }
}
