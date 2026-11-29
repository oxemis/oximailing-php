<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Result of ListsAPI::addContacts().
 */
class ContactImportResult extends ApiObject
{
    private int $added = 0;
    private int $invalid = 0;
    private int $ignored = 0;
    private int $updated = 0;

    protected function hydrate(Data $data): void
    {
        $this->added = $data->int("added");
        $this->invalid = $data->int("invalid");
        $this->ignored = $data->int("ignored");
        $this->updated = $data->int("updated");
    }

    /** Number of contacts added. */
    public function getAdded(): int
    {
        return $this->added;
    }

    /** Number of invalid contacts (not imported). */
    public function getInvalid(): int
    {
        return $this->invalid;
    }

    /** Number of contacts already in the list and ignored (mode "ignore"). */
    public function getIgnored(): int
    {
        return $this->ignored;
    }

    /** Number of contacts already in the list and updated (mode "update"). */
    public function getUpdated(): int
    {
        return $this->updated;
    }
}
