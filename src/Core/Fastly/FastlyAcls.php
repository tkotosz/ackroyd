<?php

declare(strict_types=1);

namespace Ackroyd\Core\Fastly;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Error\NoSuchAcl;
use Tkotosz\NoThrow\NoThrow;

/**
 * A service's edge ACLs through Fastly's API. ACLs belong to a version, their entries don't: an
 * entry added or removed is live at once, without a new version (only where the VCL checks the
 * ACL: `… ~ <acl>`).
 */
final readonly class FastlyAcls
{
    public const int PER_PAGE = 100;

    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    /** The active version's ACLs, by name: all of them, or the one named. */
    public function active(FastlyCredentials $credentials, ?string $name = null): ActiveAcls|NoSuchAcl|FastlyFailed
    {
        $version = $this->activeVersion($credentials);
        if (!is_int($version)) {
            return $version;
        }
        $listed = $this->api->get($credentials, "/version/$version/acl");
        if ($listed instanceof FastlyFailed) {
            return $listed;
        }
        $acls = [];
        foreach ($listed as $acl) {
            $id = is_array($acl) ? ($acl['id'] ?? null) : null;
            $aclName = is_array($acl) ? ($acl['name'] ?? null) : null;
            if (is_string($id) && is_string($aclName)) {
                $acls[] = new Acl($id, $aclName);
            }
        }
        usort($acls, static fn (Acl $a, Acl $b): int => strcmp($a->name, $b->name));
        if ($name === null) {
            return new ActiveAcls($version, $acls);
        }
        $named = array_values(array_filter($acls, static fn (Acl $acl): bool => $acl->name === $name));
        if ($named !== []) {
            return new ActiveAcls($version, $named);
        }

        return new NoSuchAcl($acls === []
            ? "Version $version (active) has no ACLs."
            : "Version $version (active) has no ACL $name; its ACLs: "
                . implode(', ', array_map(static fn (Acl $acl): string => $acl->name, $acls)) . '.');
    }

    /**
     * An ACL's entries, every page of them: a page shorter than asked is the last one. A page that
     * adds no entry ends the reading too, so an answer that ignores the page can't loop.
     *
     * @return list<AclEntry>|FastlyFailed oldest first; those of the same time as Fastly lists them
     */
    public function entries(FastlyCredentials $credentials, Acl $acl): array|FastlyFailed
    {
        $entries = [];
        $page = 0;
        do {
            ++$page;
            $path = "/acl/$acl->id/entries?per_page=" . self::PER_PAGE . "&page=$page";
            $answer = $this->api->get($credentials, $path);
            if ($answer instanceof FastlyFailed) {
                return $answer;
            }
            $before = count($entries);
            foreach ($answer as $item) {
                $entry = AclEntry::from($item);
                if ($entry !== null) {
                    $entries[$entry->id] = $entry;
                }
            }
        } while (count($answer) === self::PER_PAGE && count($entries) > $before);
        usort($entries, static fn (AclEntry $a, AclEntry $b): int => $a->created <=> $b->created);

        return $entries;
    }

    /** An entry added: live at once. */
    public function add(
        FastlyCredentials $credentials,
        Acl $acl,
        IpRange $range,
        string $comment,
    ): AclEntry|FastlyFailed {
        $form = ['ip' => $range->ip, 'negated' => 0, 'comment' => $comment];
        if ($range->subnet !== null) {
            $form['subnet'] = $range->subnet;
        }
        $added = $this->api->post($credentials, "/acl/$acl->id/entry", $form);
        if ($added instanceof FastlyFailed) {
            return $added;
        }

        return AclEntry::from($added)
            ?? new FastlyFailed(
                "POST /service/$credentials->serviceId/acl/$acl->id/entry",
                200,
                'no entry in the answer',
            );
    }

    /** An entry removed: live at once. */
    public function remove(FastlyCredentials $credentials, Acl $acl, AclEntry $entry): null|FastlyFailed
    {
        $removed = $this->api->delete($credentials, "/acl/$acl->id/entry/$entry->id");

        return $removed instanceof FastlyFailed ? $removed : null;
    }

    /** Whether a version's generated VCL checks the ACL (`… ~ <acl>`), so its entries do something. */
    public function checked(FastlyCredentials $credentials, int $version, Acl $acl): bool|FastlyFailed
    {
        $vcl = $this->api->get($credentials, "/version/$version/generated_vcl");
        if ($vcl instanceof FastlyFailed) {
            return $vcl;
        }
        $content = is_string($vcl['content'] ?? null) ? $vcl['content'] : '';
        // the pattern is this class's own: it compiles
        // @phpstan-ignore theCodingMachineSafe.function
        preg_match_all('/~\s*([A-Za-z0-9_]+)/', $content, $checked);

        return in_array($acl->name, $checked[1], true);
    }

    private function activeVersion(FastlyCredentials $credentials): int|NoSuchAcl|FastlyFailed
    {
        $details = $this->api->get($credentials, '/details');
        if ($details instanceof FastlyFailed) {
            return $details;
        }
        $active = $details['active_version'] ?? null;
        $version = is_array($active) ? ($active['number'] ?? null) : null;

        return is_int($version) ? $version : new NoSuchAcl('The service has no active version, so no ACL is in use.');
    }
}
