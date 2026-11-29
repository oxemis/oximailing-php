<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Generator;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\BouncedEmail;
use Oxemis\OxiMailing\Objects\ExclusionListPage;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Bounce list: invalid addresses (permanent errors) of your account. They are filtered out of
 * your sendings.
 *
 * @see https://api.oximailing.com/doc/#/bounces
 */
class BouncesAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the addresses of the bounce list (all of them, or those added after $lastId).
     * See getEntries() for pagination, details and synchronisation counters.
     *
     * @param int $lastId              (Optional) Only the addresses added after this ID (-1: all).
     * @return array<int, string>|null Addresses indexed by their ID, or null if the list is empty.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/bounces/get_bounces
     */
    public function getBouncedEmails(int $lastId = -1): ?array
    {
        $page = $this->getEntries($lastId);
        if ($page->count() === 0) {
            return null;
        }
        $list = [];
        foreach ($page->getEntries() as $entry) {
            $list[$entry->getId()] = $entry->getEmail();
        }
        return $list;
    }

    /**
     * Gets one page of the bounce list, with its synchronisation counters.
     *
     * Pagination: with a $limit, entries are returned by ascending ID; pass the highest ID
     * received (ExclusionListPage::getMaxId()) as $lastId of the next call, until a page is
     * empty or shorter than $limit (or use iterateEntries()).
     *
     * @param int $lastId     Only the entries after this ID (-1: from the beginning).
     * @param int|null $limit Maximum number of entries (null: no limit).
     * @param bool $details   Also get the date, the type and the reason of each bounce.
     * @param bool $force     Bypass the cache of the API (data may otherwise be a few minutes old).
     *                        Expensive: only for refreshes asked by a user, and only on the first page.
     * @return ExclusionListPage<BouncedEmail> (empty page when there is nothing to return)
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/bounces/get_bounces
     */
    public function getEntries(int $lastId = -1, ?int $limit = null, bool $details = false, bool $force = false): ExclusionListPage
    {
        $response = $this->call("GET", "/bounces", [
            "lastid" => $lastId >= 0 ? $lastId : null,
            "limit" => $limit,
            "details" => $details ? 1 : null,
            "force" => $force ? 1 : null,
        ]);
        $data = Data::of($response->json());
        $entries = [];
        foreach ($data->dataList("data") as $item) {
            $entries[] = BouncedEmail::fromData($item);
        }
        $query = $data->data("query");
        return new ExclusionListPage(
            $entries,
            $query->nullableString("x-oximailing-cs"),
            $query->nullableInt("x-oximailing-lastid"),
            $query->has("x-oximailing-details") ? $query->bool("x-oximailing-details") : null
        );
    }

    /**
     * Iterates over every entry of the bounce list, page by page.
     *
     * @param int $lastId   Start after this ID (-1: from the beginning).
     * @param int $pageSize Entries per call (default 5000).
     * @param bool $details Also get the date, the type and the reason of each bounce.
     * @return Generator<int, BouncedEmail>
     * @throws OxiMailingException
     */
    public function iterateEntries(int $lastId = -1, int $pageSize = 5000, bool $details = false): Generator
    {
        $pageSize = max(1, $pageSize);
        while (true) {
            $page = $this->getEntries($lastId, $pageSize, $details);
            foreach ($page->getEntries() as $entry) {
                yield $entry;
            }
            $max = $page->getMaxId();
            if (is_null($max) || $page->count() < $pageSize || $max <= $lastId) {
                return;
            }
            $lastId = $max;
        }
    }

    /**
     * Adds addresses to the bounce list (sent in the body of the request, not in the URL).
     *
     * @param string|array<int, string> $emails Addresses (array, or string separated by ";").
     * @return bool True when the addresses were added.
     * @throws OxiMailingException (400 "Invalid e-mail list." when no address is valid)
     * @see https://api.oximailing.com/doc/#/bounces/post_bounces
     */
    public function addEmails(string|array $emails): bool
    {
        $this->callWithJson("POST", "/bounces", ["Emails" => self::emailList($emails)]);
        return true;
    }

    /**
     * Removes addresses from the bounce list: they can receive your emails again.
     *
     * @param string|array<int, string> $emails Addresses (array, or string separated by ";").
     * @return bool True when the addresses were removed.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/bounces/delete_bounces
     */
    public function removeEmails(string|array $emails): bool
    {
        $this->callWithJson("DELETE", "/bounces", ["Emails" => self::emailList($emails)]);
        return true;
    }

    /**
     * Adds an address to the bounce list.
     *
     * Before 1.2.0 this method sent a misspelled parameter and always failed (HTTP 400).
     *
     * @param string $email The address to add.
     * @return bool         True when the address was added.
     * @throws OxiMailingException
     */
    public function addEmailToBouncelist(string $email): bool
    {
        return $this->addEmails([$email]);
    }

    /**
     * Removes an address from the bounce list.
     *
     * Before 1.2.0 this method sent a misspelled parameter and always failed (HTTP 400).
     *
     * @param string $email The address to remove.
     * @return bool         True when the address was removed.
     * @throws OxiMailingException
     */
    public function deleteEmailInBouncelist(string $email): bool
    {
        return $this->removeEmails([$email]);
    }
}
