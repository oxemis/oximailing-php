<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * Statistics of tracked sendings (TrackingAPI::getStatistics()): counters summed over every
 * requested sending.
 *
 * @see https://api.oximailing.com/doc/#/tracking/get_statistics
 */
class Statistics extends ApiObject
{
    private int $nbSent = 0;
    private int $nbBouncesHard = 0;
    private int $nbBouncesSoft = 0;
    private int $nbOpeners = 0;
    private int $nbOpens = 0;
    private int $nbClickers = 0;
    private int $nbClicks = 0;
    private int $nbUnsubs = 0;
    /** @var list<int> */
    private array $sendingIds = [];
    /** @var list<int> */
    private array $sendingIdsNotFound = [];
    private ?DateTime $startDate = null;
    private ?DateTime $endDate = null;

    protected function hydrate(Data $data): void
    {
        $this->nbSent = $data->int("NbSent");
        $this->nbBouncesHard = $data->int("NbBouncesHard");
        $this->nbBouncesSoft = $data->int("NbBouncesSoft");
        $this->nbOpeners = $data->int("NbOpeners");
        $this->nbOpens = $data->int("NbOpens");
        $this->nbClickers = $data->int("NbClickers");
        $this->nbClicks = $data->int("NbClicks");
        $this->nbUnsubs = $data->int("NbUnsubs");
        $this->sendingIds = $data->intList("SendingIds");
        $this->sendingIdsNotFound = $data->intList("SendingIdsNotFound");
        $this->startDate = $data->instant("x-startdate");
        $this->endDate = $data->instant("x-enddate");
    }

    /** Emails sent. */
    public function getNbSent(): int
    {
        return $this->nbSent;
    }

    /** Hard bounces. */
    public function getNbBouncesHard(): int
    {
        return $this->nbBouncesHard;
    }

    /** Soft bounces. */
    public function getNbBouncesSoft(): int
    {
        return $this->nbBouncesSoft;
    }

    /** Distinct recipients who opened. */
    public function getNbOpeners(): int
    {
        return $this->nbOpeners;
    }

    /** Opens (actions). */
    public function getNbOpens(): int
    {
        return $this->nbOpens;
    }

    /** Distinct recipients who clicked. */
    public function getNbClickers(): int
    {
        return $this->nbClickers;
    }

    /** Clicks (actions). */
    public function getNbClicks(): int
    {
        return $this->nbClicks;
    }

    /** Unsubscribed recipients. */
    public function getNbUnsubs(): int
    {
        return $this->nbUnsubs;
    }

    /** @return list<int> sendings with tracking found (summed statistics only) */
    public function getSendingIds(): array
    {
        return $this->sendingIds;
    }

    /** @return list<int> requested sendings without tracking */
    public function getSendingIdsNotFound(): array
    {
        return $this->sendingIdsNotFound;
    }

    /** Start of the period, when the statistics were asked between two dates. */
    public function getStartDate(): ?DateTime
    {
        return $this->startDate;
    }

    /** End of the period, when the statistics were asked between two dates. */
    public function getEndDate(): ?DateTime
    {
        return $this->endDate;
    }
}
