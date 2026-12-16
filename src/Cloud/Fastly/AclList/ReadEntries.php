<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\Fastly\AclList;

use Ackroyd\Core\Error\FastlyFailed;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Core\Fastly\FastlyCredentials;
use Tkotosz\NoThrow\NoThrow;

/**
 * Each ACL's entries, every page of them: a page shorter than asked is the last one. A page that
 * adds no entry ends the reading too, so an answer that ignores the page can't loop.
 */
final readonly class ReadEntries
{
    public const int PER_PAGE = 100;

    #[NoThrow]
    public function __construct(private FastlyApi $api)
    {
    }

    public function __invoke(FoundAcls $found): AclEntries|FastlyFailed
    {
        $entries = [];
        foreach ($found->acls as $acl) {
            $read = $this->entries($found->service->credentials, $acl);
            if ($read instanceof FastlyFailed) {
                return $read;
            }
            $entries[$acl->name] = $read;
        }

        return new AclEntries($found, $entries);
    }

    /** @return list<AclEntry>|FastlyFailed oldest first; those of the same time as Fastly lists them */
    private function entries(FastlyCredentials $credentials, Acl $acl): array|FastlyFailed
    {
        $entries = [];
        $page = 0;
        do {
            ++$page;
            $answer = $this->api->get($credentials, "/acl/$acl->id/entries?per_page=" . self::PER_PAGE . "&page=$page");
            if ($answer instanceof FastlyFailed) {
                return $answer;
            }
            $before = count($entries);
            foreach ($answer as $item) {
                $entry = AclEntry::from($item);
                if ($entry !== null) {
                    $entries[$entry->id] ??= $entry;
                }
            }
        } while (count($answer) === self::PER_PAGE && count($entries) > $before);
        $entries = array_values($entries);
        usort($entries, static fn (AclEntry $a, AclEntry $b): int => $a->created <=> $b->created);

        return $entries;
    }
}
