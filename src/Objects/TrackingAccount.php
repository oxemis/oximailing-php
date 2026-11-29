<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * A tracking account. Each tracking account has its own unsubscribe list and records its own
 * events; several tracking accounts let you keep separate unsubscribe lists (one per brand,
 * per customer...). Most accounts have only one.
 *
 * @see https://api.oximailing.com/doc/#/tracking/get_trackingaccounts
 */
class TrackingAccount extends ApiObject
{
    private string $id = "";
    private string $caption = "";

    protected function hydrate(Data $data): void
    {
        $this->id = $data->string("ID");
        $this->caption = $data->string("Caption");
    }

    /** ID of the tracking account, to pass as $trackingAccountId to the other methods. */
    public function getId(): string
    {
        return $this->id;
    }

    /** Internal caption (never shown to your recipients). */
    public function getCaption(): string
    {
        return $this->caption;
    }
}
