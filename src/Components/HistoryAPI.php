<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use DateTimeInterface;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\HistoryLog;
use Oxemis\OxiMailing\Objects\HistorySending;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * History of your sendings, and delivery logs.
 *
 * @see https://api.oximailing.com/doc/#/history
 */
class HistoryAPI extends Component
{
    /** Every sending. */
    public const TYPE_ALL = "all";
    /** Emails sent through the SMTP access (grouped by hour). */
    public const TYPE_SMTP = "smtp";
    /** Campaigns, from the OxiMailing software or from the web application. */
    public const TYPE_CAMPAIGN = "campaign";
    /** Sendings of your own program through this API. */
    public const TYPE_API = "api";

    /** Sent with the OxiMailing software installed on a computer. */
    public const SOURCE_SOFTWARE = "software";
    /** Sent with the OxiMailing web application. */
    public const SOURCE_APP = "app";
    /** Sent by your own program through the API. */
    public const SOURCE_API = "api";

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the sendings made on your account.
     *
     * Period: no date = the last 7 days; only $end: from $end - 7 days; only $start: until
     * $start + 7 days; 365 days at most.
     *
     * @param string $type                  TYPE_ALL (default), TYPE_SMTP, TYPE_CAMPAIGN or TYPE_API.
     * @param DateTimeInterface|null $start Minimum date of the sendings.
     * @param DateTimeInterface|null $end   Maximum date of the sendings.
     * @param int|null $sendingId           Only this sending.
     * @param string|null $source           Only the sendings made with this tool: SOURCE_SOFTWARE,
     *                                      SOURCE_APP or SOURCE_API (excludes SMTP sendings).
     * @return list<HistorySending> Most recent first (empty if none).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/history/get_history
     */
    public function getSendings(
        string $type = self::TYPE_ALL,
        ?DateTimeInterface $start = null,
        ?DateTimeInterface $end = null,
        ?int $sendingId = null,
        ?string $source = null
    ): array {
        $json = $this->call("GET", "/history", [
            "type" => $type,
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
            "sendingid" => $sendingId,
            "source" => $source,
        ])->json();
        $result = [];
        foreach (Data::of($json)->dataList("data") as $sending) {
            $result[] = HistorySending::fromData($sending);
        }
        return $result;
    }

    /**
     * Gets the delivery logs of an address: the technical answers of the server of the
     * recipient. Logs must be activated on your account: contact the support (HTTP 503 otherwise).
     *
     * Period: no date = the last 7 days; 7 days at most.
     *
     * @param string $email                 Address of the recipient.
     * @param DateTimeInterface|null $start Minimum date.
     * @param DateTimeInterface|null $end   Maximum date.
     * @return list<HistoryLog> (empty if none)
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/history/get_history_logs
     */
    public function getLogs(string $email, ?DateTimeInterface $start = null, ?DateTimeInterface $end = null): array
    {
        $json = $this->call("GET", "/history/logs", [
            "email" => $email,
            "start" => self::formatDate($start),
            "end" => self::formatDate($end),
        ])->json();
        $result = [];
        foreach (Data::listOf($json) as $log) {
            $result[] = HistoryLog::fromData($log);
        }
        return $result;
    }
}
