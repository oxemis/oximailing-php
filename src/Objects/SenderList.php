<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Senders of the account (SendersAPI::getSenders()).
 *
 * @see https://api.oximailing.com/doc/#/senders/get_senders
 */
class SenderList extends ApiObject
{
    /** @var list<string> */
    private array $validated = [];
    /** @var list<string> */
    private array $pending = [];

    protected function hydrate(Data $data): void
    {
        $this->validated = $data->stringList("OK");
        $this->pending = $data->stringList("PENDING");
    }

    /** @return list<string> addresses that can be used as sender */
    public function getValidated(): array
    {
        return $this->validated;
    }

    /** @return list<string> addresses waiting for the click on the validation link */
    public function getPending(): array
    {
        return $this->pending;
    }
}
