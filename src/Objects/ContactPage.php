<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

/**
 * A page of contacts of a list (ListsAPI::getContacts()), with the pagination counters sent by
 * the API in the x-contacts-* headers.
 */
final class ContactPage
{
    /**
     * @param list<array<string, mixed>> $contacts
     */
    public function __construct(
        private readonly array $contacts,
        private readonly ?int $from,
        private readonly ?int $to,
        private readonly ?int $total
    ) {
    }

    /**
     * Contacts of the page: associative arrays with "id" (ID of the contact in the list),
     * "email" and one key per field of the list.
     *
     * @return list<array<string, mixed>>
     */
    public function getContacts(): array
    {
        return $this->contacts;
    }

    /** Index of the first contact of the page (x-contacts-from, equals the offset). */
    public function getFrom(): ?int
    {
        return $this->from;
    }

    /** Index of the last contact of the page (x-contacts-to). */
    public function getTo(): ?int
    {
        return $this->to;
    }

    /** Total number of contacts of the list (x-contacts-nbcontacts). */
    public function getTotal(): ?int
    {
        return $this->total;
    }

    /** Number of contacts of this page. */
    public function count(): int
    {
        return count($this->contacts);
    }
}
