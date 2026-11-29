<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * The callback URL of a tracking account: OxiMailing posts the recorded events to it.
 *
 * @see https://api.oximailing.com/doc/#/callbacks/get_callbacks
 */
class Callback extends ApiObject
{
    private string $url = "";
    private int $minInterval = 0;
    private ?DateTime $lastOK = null;

    protected function hydrate(Data $data): void
    {
        $this->url = $data->string("URL");
        $this->minInterval = $data->int("MinInterval");
        $this->lastOK = $data->instant("LastOK");
    }

    /** Callback URL. */
    public function getUrl(): string
    {
        return $this->url;
    }

    /** Minimum time between two calls, in seconds. */
    public function getMinInterval(): int
    {
        return $this->minInterval;
    }

    /** Date and time of the last successful call (null if none yet). */
    public function getLastOK(): ?DateTime
    {
        return $this->lastOK;
    }
}
