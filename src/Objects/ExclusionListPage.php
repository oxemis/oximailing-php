<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

/**
 * One page of an exclusion list (unsubscribe list or bounce list) with its synchronisation
 * counters.
 *
 * Incremental synchronisation: store getSyncVersion() and the highest ID you received. Next
 * time, if the sync version is unchanged, ask only for the entries after your highest ID; if it
 * changed (addresses were removed), download the whole list again.
 *
 * @template T of UnsubscribedEmail|BouncedEmail
 */
final class ExclusionListPage
{
    /**
     * @param list<T> $entries
     */
    public function __construct(
        private readonly array $entries,
        private readonly ?string $syncVersion,
        private readonly ?int $lastId,
        private readonly ?bool $detailsComplete
    ) {
    }

    /**
     * Entries of the page.
     *
     * @return list<T>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * Addresses of the page.
     *
     * @return list<string>
     */
    public function getEmails(): array
    {
        $result = [];
        foreach ($this->entries as $entry) {
            $result[] = $entry->getEmail();
        }
        return $result;
    }

    /** Sync version of the list ("x-oximailing-cs"): it changes each time an address is removed. */
    public function getSyncVersion(): ?string
    {
        return $this->syncVersion;
    }

    /** Highest ID of the whole list on the server ("x-oximailing-lastid"). */
    public function getLastId(): ?int
    {
        return $this->lastId;
    }

    /** Highest ID of this page, to pass as $lastId to get the next page (null if the page is empty). */
    public function getMaxId(): ?int
    {
        $max = null;
        foreach ($this->entries as $entry) {
            $max = max($max ?? 0, $entry->getId());
        }
        return $max;
    }

    /**
     * Only when details were requested: true when every entry carries its details, false when
     * some could not be retrieved yet (their detail fields are null). Null otherwise.
     */
    public function isDetailsComplete(): ?bool
    {
        return $this->detailsComplete;
    }

    /** Number of entries of the page. */
    public function count(): int
    {
        return count($this->entries);
    }
}
