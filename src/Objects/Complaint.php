<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A spam complaint: a recipient clicked "report spam" on one of your emails.
 * The address is then blocked for any new sending (only the support can remove it).
 *
 * @see https://api.oximailing.com/doc/#/complaints/get_complaints
 */
class Complaint extends ApiObject
{
    private int $sendingId = 0;
    private string $email = "";
    private string $fromName = "";
    private string $fromMail = "";
    private string $subject = "";
    private ?DateTime $messageDate = null;
    private ?DateTime $complaintDate = null;
    private string $complaintOperator = "";

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->int("SendingId");
        $this->email = $data->string("Email");
        $this->fromName = $data->string("FromName");
        $this->fromMail = $data->string("FromMail");
        $this->subject = $data->string("Subject");
        $this->messageDate = $data->instant("MessageDate");
        $this->complaintDate = $data->instant("ComplaintDate");
        $this->complaintOperator = $data->string("ComplaintOperator");
    }

    /** Internal ID of the sending. */
    public function getSendingId(): int
    {
        return $this->sendingId;
    }

    protected function setSendingId(?int $sendingId): void
    {
        $this->sendingId = $sendingId ?? 0;
    }

    /** Email of the recipient. */
    public function getEmail(): string
    {
        return $this->email;
    }

    protected function setEmail(?string $email): void
    {
        $this->email = $email ?? "";
    }

    /** Sender name. */
    public function getFromName(): string
    {
        return $this->fromName;
    }

    protected function setFromName(?string $fromName): void
    {
        $this->fromName = $fromName ?? "";
    }

    /** Sender email. */
    public function getFromMail(): string
    {
        return $this->fromMail;
    }

    protected function setFromMail(?string $fromMail): void
    {
        $this->fromMail = $fromMail ?? "";
    }

    /** Subject of the message reported as spam. */
    public function getSubject(): string
    {
        return $this->subject;
    }

    protected function setSubject(?string $subject): void
    {
        $this->subject = $subject ?? "";
    }

    /** Date and time of the original message (null if unknown). */
    public function getMessageDate(): ?DateTime
    {
        return $this->messageDate;
    }

    protected function setMessageDate(?string $messageDate): void
    {
        $this->messageDate = Data::parseInstant($messageDate);
    }

    /** Date and time of the complaint (null if unknown). */
    public function getComplaintDate(): ?DateTime
    {
        return $this->complaintDate;
    }

    protected function setComplaintDate(?string $complaintDate): void
    {
        $this->complaintDate = Data::parseInstant($complaintDate);
    }

    /** Email operator who transmitted the spam complaint (e.g. "Orange"). */
    public function getComplaintOperator(): string
    {
        return $this->complaintOperator;
    }

    protected function setComplaintOperator(?string $complaintOperator): void
    {
        $this->complaintOperator = $complaintOperator ?? "";
    }
}
