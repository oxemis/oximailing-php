<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * Statistics of one sending (TrackingAPI::getStatisticsBySending()).
 *
 * Rates: divide clicks and unsubscriptions by getNbRecipients(), and opens by
 * getNbConsenting() (recipients who accepted open tracking), falling back to getNbRecipients()
 * for this sending when getNbConsenting() is null.
 */
class SendingStatistics extends Statistics
{
    private int $sendingId = 0;
    private string $campaignId = "";
    private string $campaignName = "";
    private ?DateTime $campaignCreatedOn = null;
    private ?int $nbRecipients = null;
    private ?int $nbConsenting = null;

    protected function hydrate(Data $data): void
    {
        parent::hydrate($data);
        $this->sendingId = $data->int("SendingId");
        $this->campaignId = $data->string("CampaignId");
        $this->campaignName = $data->string("CampaignName");
        $this->campaignCreatedOn = $data->instant("CampaignCreatedOn");
        $this->nbRecipients = $data->nullableInt("NbRecipients");
        $this->nbConsenting = $data->nullableInt("NbConsenting");
    }

    public function getSendingId(): int
    {
        return $this->sendingId;
    }

    /** Tracking campaign of the sending (shared by the sendings of the same campaign). */
    public function getCampaignId(): string
    {
        return $this->campaignId;
    }

    public function getCampaignName(): string
    {
        return $this->campaignName;
    }

    public function getCampaignCreatedOn(): ?DateTime
    {
        return $this->campaignCreatedOn;
    }

    /** Recipients selected for the sending (null if not reported by the tracking server). */
    public function getNbRecipients(): ?int
    {
        return $this->nbRecipients;
    }

    /** Recipients who consented to open tracking (null if unknown). */
    public function getNbConsenting(): ?int
    {
        return $this->nbConsenting;
    }
}
