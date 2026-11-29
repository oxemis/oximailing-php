<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Result of ListsAPI::deleteContacts().
 */
class ContactDeleteResult extends ApiObject
{
    private int $deleted = 0;
    private int $notFound = 0;

    protected function hydrate(Data $data): void
    {
        $this->deleted = $data->int("deleted");
        $this->notFound = $data->int("not_found");
    }

    /** Number of contacts deleted. */
    public function getDeleted(): int
    {
        return $this->deleted;
    }

    /** Number of addresses not found in the list. */
    public function getNotFound(): int
    {
        return $this->notFound;
    }
}
