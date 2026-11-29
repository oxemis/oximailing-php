<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A contact list managed in OxiMailing.
 *
 * @see https://api.oximailing.com/doc/#/contacts/get_lists
 */
class ContactList extends ApiObject
{
    private int $id = 0;
    private string $name = "";
    private ?int $nbContacts = null;
    /** @var list<array{key: string, label: string, type: string}> */
    private array $extraFields = [];
    /** @var list<array{key: string, label: string, type: string}> */
    private array $baseFields = [];
    private ?DateTime $createdAt = null;
    private ?DateTime $updatedAt = null;

    protected function hydrate(Data $data): void
    {
        $this->id = $data->int("ListId");
        $this->name = $data->string("ListName");
        $this->nbContacts = $data->nullableInt("NbContacts");
        $this->extraFields = self::fields($data->raw("ExtraFields"));
        $this->baseFields = self::fields($data->raw("BaseFields"));
        $this->createdAt = $data->instant("CreateAt");
        $this->updatedAt = $data->instant("UpdateAt");
    }

    /** ID of the list. */
    public function getId(): int
    {
        return $this->id;
    }

    /** Name of the list. */
    public function getName(): string
    {
        return $this->name;
    }

    /** Number of contacts; null when the list was requested without counting (withCounts = false). */
    public function getNbContacts(): ?int
    {
        return $this->nbContacts;
    }

    /**
     * Names (keys) of the custom fields of the list, usable as {{Key}} in the messages.
     *
     * @return list<string>
     */
    public function getExtraFields(): array
    {
        return array_map(static fn(array $field): string => $field["key"], $this->extraFields);
    }

    /**
     * Custom fields of the list with their label and type. Label and type are only known when
     * the list was requested with $withTypes = true (otherwise label = key and type = "").
     *
     * @return list<array{key: string, label: string, type: string}>
     */
    public function getExtraFieldDefinitions(): array
    {
        return $this->extraFields;
    }

    /**
     * Fields always available on a contact (email, firstName, lastName, phone, guidContact,
     * trackingConsent). Only returned when the list was requested with $withTypes = true.
     *
     * @return list<array{key: string, label: string, type: string}>
     */
    public function getBaseFields(): array
    {
        return $this->baseFields;
    }

    /** Creation date of the list. */
    public function getCreatedAt(): ?DateTime
    {
        return $this->createdAt;
    }

    /** Last update of the list. */
    public function getUpdatedAt(): ?DateTime
    {
        return $this->updatedAt;
    }

    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    private static function fields(mixed $fields): array
    {
        if (!is_array($fields)) {
            return [];
        }
        $result = [];
        foreach ($fields as $field) {
            if (is_scalar($field)) {
                $result[] = ["key" => (string)$field, "label" => (string)$field, "type" => ""];
            } else {
                $d = Data::of($field);
                $key = $d->string("key");
                $result[] = ["key" => $key, "label" => $d->string("label", $key), "type" => $d->string("type")];
            }
        }
        return $result;
    }
}
