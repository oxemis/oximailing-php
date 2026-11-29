<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * An event recorded on a tracked email (open, click, unsubscription, bounce, complaint...).
 *
 * @see https://api.oximailing.com/doc/#/tracking/get_events
 */
class Event extends ApiObject
{
    /** Every type of event (filter value only, never the type of an event). */
    public const EVENT_TYPE_ALL = "all";
    public const EVENT_TYPE_CLICK = "click";
    public const EVENT_TYPE_OPEN = "open";
    public const EVENT_TYPE_UNSUB = "unsub";
    public const EVENT_TYPE_SOFT_BOUNCE = "softbounce";
    public const EVENT_TYPE_HARD_BOUNCE = "hardbounce";
    /** Only available on selected accounts, please contact the support. */
    public const EVENT_TYPE_SENT = "sent";
    public const EVENT_TYPE_COMPLAINT = "complaint";

    private int $sendingId = 0;
    private ?DateTime $eventDate = null;
    private string $eventEmail = "";
    private string $eventType = "";
    /** @var array<array-key, mixed> */
    private array $eventInfo = [];

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->int("SendingId");
        $this->eventDate = $data->instant("EventDate");
        $this->eventEmail = $data->string("EventEmail");
        $this->eventType = $data->string("EventType");

        $infos = $data->raw("EventInfos");
        if (is_string($infos)) {
            $infos = json_decode($infos, true);
        }
        $infos = Data::normalize($infos);
        $this->eventInfo = is_array($infos) ? $infos : [];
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

    /** Date and time of the event (null if unknown). */
    public function getEventDate(): ?DateTime
    {
        return $this->eventDate;
    }

    protected function setEventDate(?string $eventDate): void
    {
        $this->eventDate = Data::parseInstant($eventDate);
    }

    /** Email address at the origin of the event. */
    public function getEventEmail(): string
    {
        return $this->eventEmail;
    }

    protected function setEventEmail(?string $eventEmail): void
    {
        $this->eventEmail = $eventEmail ?? "";
    }

    /** Type of the event: one of the EVENT_TYPE_* constants (except EVENT_TYPE_ALL). */
    public function getEventType(): string
    {
        return $this->eventType;
    }

    protected function setEventType(?string $eventType): void
    {
        $this->eventType = $eventType ?? "";
    }

    /**
     * Additional information about the event, for example the clicked "URL" of a click event
     * or the "EmailingName" of the campaign.
     *
     * @return array<array-key, mixed>
     */
    public function getEventInfo(): array
    {
        return $this->eventInfo;
    }

    /**
     * @param array<array-key, mixed>|null $eventInfo
     */
    protected function setEventInfo(?array $eventInfo): void
    {
        $this->eventInfo = $eventInfo ?? [];
    }
}
