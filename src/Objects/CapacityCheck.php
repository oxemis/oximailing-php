<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Answer of SendAPI::checkCapacity(): can these emails be sent at that date?
 * Nothing is sent, reserved or consumed by the check.
 *
 * @see https://api.oximailing.com/doc/#/send/post_send_check
 */
class CapacityCheck extends ApiObject
{
    /** Not enough volume (subscription + credits) at that date. */
    public const REASON_NOT_ENOUGH_CREDIT = "NOT_ENOUGH_CREDIT";
    /** Above the maximum number of emails per sending. */
    public const REASON_NOT_ENOUGH_CREDIT_SEND = "NOT_ENOUGH_CREDIT_SEND";
    /** Above the daily quota of that day. */
    public const REASON_NOT_ENOUGH_CREDIT_DAY = "NOT_ENOUGH_CREDIT_DAY";
    /** More than 90 days in the future. */
    public const REASON_TOO_FAR_IN_FUTURE = "TOO_FAR_IN_FUTURE";
    /** The sending service is disabled on the account. */
    public const REASON_SENDING_SERVICE_INACTIVE = "SENDING_SERVICE_INACTIVE";

    private bool $canSend = false;
    private ?string $reason = null;
    private ?int $failedIndex = null;
    /** @var list<CapacityCheckDetail> */
    private array $details = [];

    protected function hydrate(Data $data): void
    {
        $this->canSend = $data->bool("CanSend");
        $this->reason = $data->nullableString("Reason");
        $this->failedIndex = $data->nullableInt("FailedIndex");
        $this->details = [];
        foreach ($data->dataList("Details") as $detail) {
            $this->details[] = CapacityCheckDetail::fromData($detail);
        }
    }

    /** True if every checked sending can be made. */
    public function canSend(): bool
    {
        return $this->canSend;
    }

    /** Why a sending was refused: one of the REASON_* constants (null when canSend() is true). */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    /** Index of the refused sending in the list you checked (null when canSend() is true). */
    public function getFailedIndex(): ?int
    {
        return $this->failedIndex;
    }

    /**
     * One entry per checked sending, up to and including the refused one.
     *
     * @return list<CapacityCheckDetail>
     */
    public function getDetails(): array
    {
        return $this->details;
    }
}
