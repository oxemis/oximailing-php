<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use DateTimeInterface;
use InvalidArgumentException;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\Event;
use Oxemis\OxiMailing\Objects\Report;
use Oxemis\OxiMailing\Objects\SendingStatistics;
use Oxemis\OxiMailing\Objects\Statistics;
use Oxemis\OxiMailing\Objects\StatisticsBySending;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Tracking of your emails: events, statistics and report URLs.
 * Tracking must be enabled on the message (Message::setTrackEmails(true)).
 *
 * @see https://api.oximailing.com/doc/#/tracking
 */
class TrackingAPI extends Component
{
    public const EVENT_TYPE_ALL = "all";
    public const EVENT_TYPE_CLICK = "click";
    public const EVENT_TYPE_OPEN = "open";
    public const EVENT_TYPE_UNSUB = "unsub";
    public const EVENT_TYPE_SOFT_BOUNCE = "softbounce";
    public const EVENT_TYPE_HARD_BOUNCE = "hardbounce";
    public const EVENT_TYPE_SENT = "sent";
    public const EVENT_TYPE_COMPLAINT = "complaint";

    public const LANGUAGE_EN = "en";
    public const LANGUAGE_FR = "fr";

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the events recorded on your tracked emails.
     *
     * Period:
     * - no date: the last 7 days;
     * - only $end: from $end - 7 days; only $start: until $start + 7 days;
     * - both dates: the period as is, without length limit;
     * - $start can't be older than 3 years: an older start is moved to 3 years ago and the end
     *   is then recomputed to start + 7 days.
     * $end is excluded.
     *
     * When you filter on a sending without tracking account, the other tracking accounts are
     * searched if the default one has no event for this sending (giving the account is faster).
     *
     * @param string|array<int, string> $type     Type(s) of events: one of the EVENT_TYPE_* constants,
     *                                            an array of them, or a string like "open,click".
     *                                            EVENT_TYPE_ALL for everything ("sent" is only available on
     *                                            selected accounts).
     * @param string|null $email                  (Optional) only the events of this address.
     * @param DateTimeInterface|null $start       (Optional) minimum date of the events.
     * @param DateTimeInterface|null $end         (Optional) maximum date of the events (excluded).
     * @param int|null $sendingId                 (Optional) only the events of this sending.
     * @param string $trackingAccountId           (Optional) tracking account ("" = default account).
     * @return array<int, Event>|null             The events, or null if none.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/tracking/get_events
     */
    public function getEvents(
        string|array $type,
        ?string $email = null,
        ?DateTimeInterface $start = null,
        ?DateTimeInterface $end = null,
        ?int $sendingId = null,
        string $trackingAccountId = ""
    ): ?array {
        if (is_array($type)) {
            $type = implode(",", array_map("trim", $type));
        }

        $json = $this->call("GET", "/events", [
            "type" => $type,
            "email" => empty($email) ? null : $email,
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
            "sendingid" => empty($sendingId) ? null : $sendingId,
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ])->json();
        if (is_null($json)) {
            return null;
        }

        $list = [];
        foreach (Data::of($json)->dataList("data") as $event) {
            $list[] = Event::fromData($event);
        }
        return empty($list) ? null : $list;
    }

    /**
     * Gets the URL of the tracking report of a sending.
     * When several reports are returned, the first one is given: see getReports().
     *
     * @param int $sendingId
     * @param string $lng Language of the report: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return string URL of the report.
     * @throws OxiMailingException (404 when the sending is unknown)
     * @see https://api.oximailing.com/doc/#/tracking/get_report
     */
    public function getReportURL(int $sendingId, string $lng = "en"): string
    {
        $reports = $this->getReports($sendingId, $lng);
        return empty($reports) ? "" : $reports[0]->getUrl();
    }

    /**
     * Gets the URLs of the tracking reports of one or several sendings. Sendings of the same
     * tracking campaign share one report: there is one entry per campaign.
     *
     * @param int|string|array<int, int|string> $sendingIds One ID, an array of IDs, or "12,13".
     * @param string $lng Language of the reports: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return list<Report>
     * @throws OxiMailingException (404 when no sending is known)
     * @see https://api.oximailing.com/doc/#/tracking/get_report
     */
    public function getReports(int|string|array $sendingIds, string $lng = "en"): array
    {
        $json = $this->call("GET", "/report", ["sendingid" => self::idList($sendingIds), "lng" => $lng])->json();
        $result = [];
        foreach (Data::listOf($json) as $report) {
            $result[] = Report::fromData($report);
        }
        return $result;
    }

    /**
     * Get statistics (nb opens, nb clicks...) for one SendingID, as returned by the API.
     * Prefer getStatistics(), which returns an object with getters.
     *
     * @param int $sendingId
     * @return object|null Object with the properties NbSent, NbBouncesHard, NbBouncesSoft, NbOpeners,
     *                     NbOpens, NbClickers, NbClicks, NbUnsubs, SendingIds, SendingIdsNotFound;
     *                     null when no tracking is found for the sending.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/tracking/get_statistics
     */
    public function getStatisticsForSendingId(int $sendingId): ?object
    {
        $json = $this->call("GET", "/statistics", ["sendingid" => $sendingId])->json(false);
        return is_object($json) ? $json : null;
    }

    /**
     * Gets the statistics of sendings, summed into one object: either of the given sendings,
     * or of the sendings made between two dates.
     *
     * Dates: when only one is given, the period is 30 days; $start can't be older than 365 days.
     *
     * @param int|string|array<int, int|string>|null $sendingIds Sending ID(s) (one, an array, or "12,13"),
     *                                                         or null to use the dates.
     * @param DateTimeInterface|null $start Minimum date of the sendings (only without sending IDs).
     * @param DateTimeInterface|null $end   Maximum date of the sendings (only without sending IDs).
     * @return Statistics|null Null when no tracking is found.
     * @throws OxiMailingException
     * @throws InvalidArgumentException when both or none of sending IDs and dates are given
     * @see https://api.oximailing.com/doc/#/tracking/get_statistics
     */
    public function getStatistics(int|string|array|null $sendingIds = null, ?DateTimeInterface $start = null, ?DateTimeInterface $end = null): ?Statistics
    {
        $json = $this->call("GET", "/statistics", self::statisticsQuery($sendingIds, $start, $end, false))->json();
        return is_array($json) ? Statistics::fromData(Data::of($json)) : null;
    }

    /**
     * Gets the statistics with one entry per sending, to attribute them to your campaigns.
     * Same parameters as getStatistics().
     *
     * @param int|string|array<int, int|string>|null $sendingIds
     * @return StatisticsBySending|null Null when no tracking is found.
     * @throws OxiMailingException
     * @throws InvalidArgumentException when both or none of sending IDs and dates are given
     * @see https://api.oximailing.com/doc/#/tracking/get_statistics
     */
    public function getStatisticsBySending(int|string|array|null $sendingIds = null, ?DateTimeInterface $start = null, ?DateTimeInterface $end = null): ?StatisticsBySending
    {
        $json = $this->call("GET", "/statistics", self::statisticsQuery($sendingIds, $start, $end, true))->json();
        if (!is_array($json)) {
            return null;
        }
        $data = Data::of($json);
        $sendings = [];
        foreach ($data->dataList("data") as $item) {
            $sendings[] = SendingStatistics::fromData($item);
        }
        $query = $data->data("query");
        return new StatisticsBySending(
            $sendings,
            $data->intList("SendingIdsNotFound"),
            $query->instant("x-startdate"),
            $query->instant("x-enddate")
        );
    }

    /**
     * @param int|string|array<int, int|string>|null $sendingIds
     * @return array<string, mixed>
     */
    private static function statisticsQuery(int|string|array|null $sendingIds, ?DateTimeInterface $start, ?DateTimeInterface $end, bool $bySending): array
    {
        $ids = is_null($sendingIds) ? "" : self::idList($sendingIds);
        $hasDates = !is_null($start) || !is_null($end);
        if ($ids !== "" && $hasDates) {
            throw new InvalidArgumentException("Give either sending IDs or dates, not both.");
        }
        if ($ids === "" && !$hasDates) {
            throw new InvalidArgumentException("Give sending IDs or at least one date.");
        }
        return [
            "sendingid" => $ids !== "" ? $ids : null,
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
            "bysending" => $bySending ? "1" : null,
        ];
    }
}
