<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * An address of the bounce list (BouncesAPI::getEntries()).
 * getDateAdded(), getType() and getReason() are only filled when the details are requested.
 */
class BouncedEmail extends ApiObject
{
    /** Added manually (application or API). */
    public const TYPE_MANUAL = "manual";
    /** Permanent error (hard bounce). */
    public const TYPE_HARD = "hard";
    /** Repeated temporary errors (soft bounces) turned permanent. */
    public const TYPE_SOFT_TO_HARD = "soft_to_hard";

    private int $id = 0;
    private string $email = "";
    private ?DateTime $dateAdded = null;
    private ?string $type = null;
    private ?string $reason = null;

    protected function hydrate(Data $data): void
    {
        $this->id = $data->int("Id");
        $this->email = $data->string("Email");
        $this->dateAdded = $data->instant("DateAdded");
        $this->type = $data->nullableString("Type");
        $this->reason = $data->nullableString("Reason");
    }

    /** Internal ID of the entry (IDs grow: use the highest one as $lastId of your next call). */
    public function getId(): int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    /** When the address was added (details only; null if not requested or unknown). */
    public function getDateAdded(): ?DateTime
    {
        return $this->dateAdded;
    }

    /** Kind of bounce: one of the TYPE_* constants (details only; null if not requested or unknown). */
    public function getType(): ?string
    {
        return $this->type;
    }

    /** Reason of the bounce, as detected in the error message (details only; null if not requested or unknown). */
    public function getReason(): ?string
    {
        return $this->reason;
    }
}
