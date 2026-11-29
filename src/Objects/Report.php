<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * URL of a tracking report (TrackingAPI::getReports()). Sendings of the same tracking campaign
 * share one report.
 *
 * @see https://api.oximailing.com/doc/#/tracking/get_report
 */
class Report extends ApiObject
{
    /** @var list<int> */
    private array $sendingIds = [];
    private string $url = "";

    protected function hydrate(Data $data): void
    {
        $this->sendingIds = $data->intList("SendingId");
        $this->url = $data->string("ReportUrl");
    }

    /** @return list<int> sendings covered by the report */
    public function getSendingIds(): array
    {
        return $this->sendingIds;
    }

    /** URL of the report. */
    public function getUrl(): string
    {
        return $this->url;
    }
}
