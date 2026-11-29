<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A sending of the history: a campaign, an API sending, or one hour of SMTP emails.
 * Subject, sender and source are not returned for SMTP sendings (privacy).
 *
 * @see https://api.oximailing.com/doc/#/history/get_history
 */
class HistorySending extends ApiObject
{
    public const TYPE_SMTP = "SMTP";
    public const TYPE_CAMPAIGN = "Campaign";
    public const TYPE_API = "API";

    /** Sent with the OxiMailing software installed on a computer. */
    public const SOURCE_SOFTWARE = "SOFTWARE";
    /** Sent with the OxiMailing web application. */
    public const SOURCE_APP = "APP";
    /** Sent by your own program through the API. */
    public const SOURCE_API = "API";

    private int $sendingId = 0;
    private ?DateTime $startDate = null;
    private ?DateTime $endDate = null;
    private string $server = "";
    private int $totalEmails = 0;
    private string $type = "";
    private ?string $subject = null;
    private ?string $sender = null;
    private ?string $campaign = null;
    private ?string $source = null;

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->int("SendingId");
        $this->startDate = $data->instant("StartDate");
        $this->endDate = $data->instant("EndDate");
        $this->server = $data->string("Server");
        $this->totalEmails = $data->int("TotalEmails");

        $infos = $data->raw("SendingInfos");
        if (is_string($infos)) {
            $infos = json_decode($infos, true);
        }
        $infos = Data::of($infos);
        $this->type = $infos->string("type");
        $this->subject = $infos->nullableString("subject");
        $this->sender = $infos->nullableString("sender");
        $this->campaign = $infos->nullableString("campaign");
        $this->source = $infos->nullableString("source");
    }

    public function getSendingId(): int
    {
        return $this->sendingId;
    }

    /** Beginning of the sending. */
    public function getStartDate(): ?DateTime
    {
        return $this->startDate;
    }

    /** End of the sending (for SMTP: start + 1 hour; null while a sending is in progress). */
    public function getEndDate(): ?DateTime
    {
        return $this->endDate;
    }

    /** Server used to send the messages. */
    public function getServer(): string
    {
        return $this->server;
    }

    /** Number of recipients (for SMTP: number of emails sent during the hour). */
    public function getTotalEmails(): int
    {
        return $this->totalEmails;
    }

    /** One of the TYPE_* constants. */
    public function getType(): string
    {
        return $this->type;
    }

    /** Subject of the message (null for SMTP sendings). */
    public function getSubject(): ?string
    {
        return $this->subject;
    }

    /** Sender address (null for SMTP sendings). */
    public function getSender(): ?string
    {
        return $this->sender;
    }

    /** Campaign name given when sending (null if none). */
    public function getCampaign(): ?string
    {
        return $this->campaign;
    }

    /** Tool used to send: one of the SOURCE_* constants (null for SMTP sendings). */
    public function getSource(): ?string
    {
        return $this->source;
    }
}
