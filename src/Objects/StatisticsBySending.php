<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;

/**
 * Statistics with one entry per sending (TrackingAPI::getStatisticsBySending()).
 */
final class StatisticsBySending
{
    /**
     * @param list<SendingStatistics> $sendings
     * @param list<int> $sendingIdsNotFound
     */
    public function __construct(
        private readonly array $sendings,
        private readonly array $sendingIdsNotFound,
        private readonly ?DateTime $startDate,
        private readonly ?DateTime $endDate
    ) {
    }

    /** @return list<SendingStatistics> */
    public function getSendings(): array
    {
        return $this->sendings;
    }

    /** @return list<int> requested sendings without tracking */
    public function getSendingIdsNotFound(): array
    {
        return $this->sendingIdsNotFound;
    }

    /** Start of the period (null when asked by sending IDs). */
    public function getStartDate(): ?DateTime
    {
        return $this->startDate;
    }

    /** End of the period (null when asked by sending IDs). */
    public function getEndDate(): ?DateTime
    {
        return $this->endDate;
    }
}
