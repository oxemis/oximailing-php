<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Synchronisation counters of the unsubscribe list of one tracking account
 * (BlacklistsAPI::getSyncInfo()).
 *
 * Compare them with the values you stored after your last synchronisation:
 * - same sync version and same last ID: nothing changed, nothing to download;
 * - same sync version, higher last ID: addresses were only added, download from your last ID;
 * - different sync version: addresses were removed, download the whole list again.
 */
class TrackingAccountSyncInfo extends ApiObject
{
    private string $id = "";
    private string $caption = "";
    private ?string $syncVersion = null;
    private int $lastId = 0;
    private ?string $error = null;

    protected function hydrate(Data $data): void
    {
        $this->id = $data->string("Id");
        $this->caption = $data->string("Caption");
        $this->syncVersion = $data->nullableString("Cs");
        $this->lastId = $data->int("LastId");
        $this->error = $data->nullableString("Error");
    }

    /** ID of the tracking account. */
    public function getId(): string
    {
        return $this->id;
    }

    /** Internal caption of the tracking account. */
    public function getCaption(): string
    {
        return $this->caption;
    }

    /** Sync version of the list ("Cs"): it changes each time an address is removed. Null if unknown yet. */
    public function getSyncVersion(): ?string
    {
        return $this->syncVersion;
    }

    /** Highest ID of the list. */
    public function getLastId(): int
    {
        return $this->lastId;
    }

    /** Error message when the list of this account could not be refreshed (retry later), null otherwise. */
    public function getError(): ?string
    {
        return $this->error;
    }

    public function hasError(): bool
    {
        return !is_null($this->error);
    }
}
