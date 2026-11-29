<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Generator;
use InvalidArgumentException;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\ContactDeleteResult;
use Oxemis\OxiMailing\Objects\ContactImportResult;
use Oxemis\OxiMailing\Objects\ContactList;
use Oxemis\OxiMailing\Objects\ContactPage;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Contact lists managed in OxiMailing, and their contacts.
 * To send a message to a list, see Message::setList().
 *
 * @see https://api.oximailing.com/doc/#/contacts
 */
class ListsAPI extends Component
{
    /** Contacts already in the list are not imported again. */
    public const MODE_IGNORE = "ignore";
    /** Every contact is imported, duplicates included. */
    public const MODE_INSERT = "insert";
    /** Contacts already in the list are updated with the new values. */
    public const MODE_UPDATE = "update";

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets your contact lists.
     *
     * @param bool $withTypes  Also get the label and type of the fields, and the base fields
     *                         (ContactList::getExtraFieldDefinitions(), getBaseFields()).
     * @param bool $withCounts Count the contacts of each list (default). false is much faster on
     *                         large accounts: getNbContacts() is then null.
     * @return list<ContactList> (empty if you have no list)
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/contacts/get_lists
     */
    public function getLists(bool $withTypes = false, bool $withCounts = true): array
    {
        $json = $this->call("GET", "/lists", [
            "withTypes" => $withTypes ? "true" : null,
            "withCounts" => $withCounts ? null : "0",
        ])->json();
        $result = [];
        foreach (Data::listOf($json) as $list) {
            $result[] = ContactList::fromData($list);
        }
        return $result;
    }

    /**
     * Gets one contact list.
     *
     * @param int $listId     ID of the list.
     * @param bool $withTypes Also get the label and type of the fields, and the base fields.
     * @return ContactList|null Null when there is no list with this ID.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/contacts/get_lists__ListId_
     */
    public function getList(int $listId, bool $withTypes = false): ?ContactList
    {
        try {
            $json = $this->call("GET", "/lists/" . $listId, ["withTypes" => $withTypes ? "true" : null])->json();
        } catch (OxiMailingException $e) {
            if ($e->getHttpStatus() === 404) {
                return null;
            }
            throw $e;
        }
        return is_null($json) ? null : ContactList::fromData(Data::of($json));
    }

    /**
     * Creates an empty list.
     *
     * @param string $name                  Name of the list.
     * @param array<int, string> $extraFields Custom fields stored with each contact, in addition to
     *                                      the base fields (e.g. ["CustomerName", "CustomerId"]).
     * @return ContactList The new list.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/contacts/post_lists_
     */
    public function createList(string $name, array $extraFields = []): ContactList
    {
        $form = ["name" => $name];
        if (!empty($extraFields)) {
            $form["structure"] = implode(";", $extraFields);
        }
        return ContactList::fromData(Data::of($this->callWithForm("POST", "/lists", $form)->json()));
    }

    /**
     * Renames a list.
     *
     * @return ContactList The list, updated.
     * @throws OxiMailingException (404 when there is no list with this ID)
     * @see https://api.oximailing.com/doc/#/contacts/post_lists__ListId__rename
     */
    public function renameList(int $listId, string $newName): ContactList
    {
        $json = $this->callWithForm("POST", "/lists/" . $listId . "/rename", ["name" => $newName])->json();
        return ContactList::fromData(Data::of($json));
    }

    /**
     * Deletes a list and its contacts, permanently.
     *
     * @return bool True when the list was deleted.
     * @throws OxiMailingException (404 when there is no list with this ID)
     * @see https://api.oximailing.com/doc/#/contacts/delete_lists__ListId_
     */
    public function deleteList(int $listId): bool
    {
        $this->call("DELETE", "/lists/" . $listId);
        return true;
    }

    /**
     * Gets the contacts of a list, all of them or one page.
     *
     * @param int $listId       ID of the list.
     * @param int|null $limit   Maximum number of contacts (null: all of them).
     * @param int|null $offset  Number of contacts to skip (0-based).
     * @return ContactPage The contacts and the pagination counters (total number of contacts...).
     * @throws OxiMailingException (404 when there is no list with this ID)
     * @see https://api.oximailing.com/doc/#/contacts/get_lists__ListId__contacts
     */
    public function getContacts(int $listId, ?int $limit = null, ?int $offset = null): ContactPage
    {
        $response = $this->call("GET", "/lists/" . $listId . "/contacts", ["limit" => $limit, "offset" => $offset]);
        $json = Data::normalize($response->json());
        $contacts = [];
        if (is_array($json)) {
            foreach ($json as $contact) {
                if (is_array($contact)) {
                    $row = [];
                    foreach ($contact as $key => $value) {
                        $row[(string)$key] = $value;
                    }
                    $contacts[] = $row;
                }
            }
        }
        return new ContactPage(
            $contacts,
            self::headerInt($response->getHeader("x-contacts-from")),
            self::headerInt($response->getHeader("x-contacts-to")),
            self::headerInt($response->getHeader("x-contacts-nbcontacts"))
        );
    }

    /**
     * Iterates over every contact of a list, page by page.
     *
     * @param int $listId   ID of the list.
     * @param int $pageSize Contacts per call (default 1000).
     * @return Generator<int, array<string, mixed>>
     * @throws OxiMailingException
     */
    public function iterateContacts(int $listId, int $pageSize = 1000): Generator
    {
        $pageSize = max(1, $pageSize);
        $offset = 0;
        while (true) {
            $page = $this->getContacts($listId, $pageSize, $offset);
            foreach ($page->getContacts() as $contact) {
                yield $contact;
            }
            $offset += $page->count();
            $total = $page->getTotal();
            if ($page->count() < $pageSize || (!is_null($total) && $offset >= $total)) {
                return;
            }
        }
    }

    /**
     * Adds contacts to a list (sent in the body of the request).
     *
     * $contacts can be:
     * - a list of addresses: ["jane@example.com", "joe@example.com"];
     * - addresses with their fields: ["jane@example.com" => ["CustomerName" => "Jane", "CustomerId" => 12], ...];
     * - a list of rows with an "email" key: [["email" => "jane@example.com", "CustomerName" => "Jane"], ...].
     * Fields must exist in the list (see createList()).
     *
     * @param int $listId         ID of the list.
     * @param array<int|string, mixed> $contacts
     * @param string $mode        What to do with contacts already in the list: MODE_IGNORE (default),
     *                            MODE_INSERT or MODE_UPDATE.
     * @throws OxiMailingException (404 when there is no list with this ID)
     * @throws InvalidArgumentException when a row has no "email"
     * @see https://api.oximailing.com/doc/#/contacts/post_lists__ListId__contacts
     */
    public function addContacts(int $listId, array $contacts, string $mode = self::MODE_IGNORE): ContactImportResult
    {
        $json = $this->callWithForm("POST", "/lists/" . $listId . "/contacts", [
            "contacts" => self::encodeJson(self::normalizeContacts($contacts)),
            "mode" => $mode,
        ])->json();
        return ContactImportResult::fromData(Data::of($json));
    }

    /**
     * Deletes contacts from a list, permanently.
     *
     * @param int $listId                      ID of the list.
     * @param string|array<int, string> $emails Addresses (array, or string separated by ";").
     * @throws OxiMailingException (404 when there is no list with this ID)
     * @see https://api.oximailing.com/doc/#/contacts/delete_lists__ListId__contacts
     */
    public function deleteContacts(int $listId, string|array $emails): ContactDeleteResult
    {
        // The API reads this parameter from the query string only for DELETE.
        $json = $this->call("DELETE", "/lists/" . $listId . "/contacts", [
            "emails" => implode(";", self::emailList($emails)),
        ])->json();
        return ContactDeleteResult::fromData(Data::of($json));
    }

    /**
     * @param array<int|string, mixed> $contacts
     * @return array<int|string, mixed>
     */
    private static function normalizeContacts(array $contacts): array
    {
        if (!array_is_list($contacts)) {
            return $contacts;
        }
        $hasRows = false;
        foreach ($contacts as $contact) {
            if (is_array($contact)) {
                $hasRows = true;
                break;
            }
        }
        if (!$hasRows) {
            return $contacts;
        }
        $result = [];
        foreach ($contacts as $contact) {
            if (is_string($contact)) {
                $result[$contact] = new \stdClass();
                continue;
            }
            if (!is_array($contact)) {
                continue;
            }
            $email = null;
            foreach ($contact as $key => $value) {
                if (strtolower((string)$key) === "email" && is_string($value)) {
                    $email = $value;
                    unset($contact[$key]);
                }
            }
            if (is_null($email)) {
                throw new InvalidArgumentException("Each contact must have an 'email'.");
            }
            $result[$email] = (object)$contact;
        }
        return $result;
    }

    private static function headerInt(?string $value): ?int
    {
        return (!is_null($value) && is_numeric(trim($value))) ? (int)trim($value) : null;
    }
}
