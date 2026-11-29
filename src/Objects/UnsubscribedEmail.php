<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * An address of an unsubscribe list (BlacklistsAPI::getEntries()).
 * getDateAdded() and getSource() are only filled when the details are requested.
 */
class UnsubscribedEmail extends ApiObject
{
    /** Unsubscribe link of a message (#UNSUB#). */
    public const SOURCE_LINK = "link";
    /** Global unsubscribe link (#UNSUBALL#). */
    public const SOURCE_GLOBAL_LINK = "global_link";
    /** Spam complaint. */
    public const SOURCE_SPAM_COMPLAINT = "spam_complaint";
    /** Added manually (application or API). */
    public const SOURCE_MANUAL = "manual";
    /** List-Unsubscribe header (unsubscribe button of the mailbox). */
    public const SOURCE_LIST_UNSUBSCRIBE = "list_unsubscribe";

    private int $id = 0;
    private string $email = "";
    private ?DateTime $dateAdded = null;
    private ?string $source = null;

    protected function hydrate(Data $data): void
    {
        $this->id = $data->int("Id");
        $this->email = $data->string("Email");
        $this->dateAdded = $data->instant("DateAdded");
        $this->source = $data->nullableString("Source");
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

    /** How the recipient unsubscribed: one of the SOURCE_* constants (details only; null if not requested or unknown). */
    public function getSource(): ?string
    {
        return $this->source;
    }
}
