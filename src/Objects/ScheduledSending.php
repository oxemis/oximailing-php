<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A sending scheduled for later, not sent yet.
 *
 * @see https://api.oximailing.com/doc/#/send/get_scheduled
 */
class ScheduledSending extends ApiObject
{
    private string $sendingId = "";
    private ?DateTime $scheduledDateTime = null;
    private int $nbMails = 0;
    private string $campaign = "";
    private string $subject = "";
    private string $from = "";

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->string("SendingId");
        $this->scheduledDateTime = $data->instant("ScheduledDateTime");
        $this->nbMails = $data->int("NbMails");
        $this->campaign = $data->string("Campaign");
        $this->subject = $data->string("Subject");
        $this->from = $data->string("From");
    }

    /**
     * Internal ID of the sending, as a string (historical type; see getSendingIdAsInt()).
     * Pass it to SendAPI::deleteScheduled() to cancel the sending.
     */
    public function getSendingId(): string
    {
        return $this->sendingId;
    }

    /** Internal ID of the sending, as an integer. */
    public function getSendingIdAsInt(): int
    {
        return (int)$this->sendingId;
    }

    protected function setSendingId(int|string|null $sendingId): void
    {
        $this->sendingId = (string)($sendingId ?? "");
    }

    /** Date and time at which the sending will start (null if unknown). */
    public function getScheduledDateTime(): ?DateTime
    {
        return $this->scheduledDateTime;
    }

    protected function setScheduledDateTime(?string $scheduledDateTime): void
    {
        $this->scheduledDateTime = Data::parseInstant($scheduledDateTime);
    }

    /** Name of the campaign given when sending ("" if none). */
    public function getCampaign(): string
    {
        return $this->campaign;
    }

    protected function setCampaign(?string $campaign): void
    {
        $this->campaign = $campaign ?? "";
    }

    /** Number of emails of the sending. */
    public function getNbMails(): int
    {
        return $this->nbMails;
    }

    protected function setNbMails(?int $nbMails): void
    {
        $this->nbMails = $nbMails ?? 0;
    }

    /** Subject of the message. */
    public function getSubject(): string
    {
        return $this->subject;
    }

    protected function setSubject(?string $subject): void
    {
        $this->subject = $subject ?? "";
    }

    /** Sender address of the message. */
    public function getFrom(): string
    {
        return $this->from;
    }

    protected function setFrom(?string $from): void
    {
        $this->from = $from ?? "";
    }
}
