<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Generator;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\ExclusionListPage;
use Oxemis\OxiMailing\Objects\TrackingAccountSyncInfo;
use Oxemis\OxiMailing\Objects\UnsubscribedEmail;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Unsubscribe lists: the addresses of the recipients who unsubscribed. Each tracking account
 * has its own unsubscribe list; when $trackingAccountId is "" (default), the default tracking
 * account is used (see TrackingAccountsAPI). Recipients of the unsubscribe list are filtered
 * out of your sendings.
 *
 * The historical name of the route is /blacklists.
 *
 * @see https://api.oximailing.com/doc/#/blacklists
 */
class BlacklistsAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the addresses of an unsubscribe list (all of them, or those added after $lastId).
     * See getEntries() for pagination, details and synchronisation counters.
     *
     * @param int $lastId               (Optional) Only the addresses added after this ID (-1: all).
     * @param string $trackingAccountId (Optional) Tracking account ("" = default account).
     * @return array<int, string>|null  Addresses indexed by their ID, or null if the list is empty.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/blacklists/get_blacklists
     */
    public function getBlacklistedEmails(int $lastId = -1, string $trackingAccountId = ""): ?array
    {
        $page = $this->getEntries($lastId, null, false, $trackingAccountId);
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
     * Gets one page of an unsubscribe list, with its synchronisation counters.
     *
     * Pagination: with a $limit, entries are returned by ascending ID; pass the highest ID
     * received (ExclusionListPage::getMaxId()) as $lastId of the next call, until a page is
     * empty or shorter than $limit (or use iterateEntries()). Without $limit, everything after
     * $lastId is returned in one answer.
     *
     * @param int $lastId               Only the entries after this ID (-1: from the beginning).
     * @param int|null $limit           Maximum number of entries (null: no limit).
     * @param bool $details             Also get the date and the source of each unsubscription.
     * @param string $trackingAccountId Tracking account ("" = default account).
     * @return ExclusionListPage<UnsubscribedEmail> (empty page when there is nothing to return)
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/blacklists/get_blacklists
     */
    public function getEntries(int $lastId = -1, ?int $limit = null, bool $details = false, string $trackingAccountId = ""): ExclusionListPage
    {
        $response = $this->call("GET", "/blacklists", [
            "lastid" => $lastId >= 0 ? $lastId : null,
            "limit" => $limit,
            "details" => $details ? 1 : null,
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ]);
        $data = Data::of($response->json());
        $entries = [];
        foreach ($data->dataList("data") as $item) {
            $entries[] = UnsubscribedEmail::fromData($item);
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
     * Iterates over every entry of an unsubscribe list, page by page.
     *
     * @param int $lastId               Start after this ID (-1: from the beginning).
     * @param int $pageSize             Entries per call (default 5000).
     * @param bool $details             Also get the date and the source of each unsubscription.
     * @param string $trackingAccountId Tracking account ("" = default account).
     * @return Generator<int, UnsubscribedEmail>
     * @throws OxiMailingException
     */
    public function iterateEntries(int $lastId = -1, int $pageSize = 5000, bool $details = false, string $trackingAccountId = ""): Generator
    {
        $pageSize = max(1, $pageSize);
        while (true) {
            $page = $this->getEntries($lastId, $pageSize, $details, $trackingAccountId);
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
     * Gets the synchronisation counters of the unsubscribe lists of every tracking account in
     * one call, without any address: compare them with yours to download only the lists that
     * changed (see TrackingAccountSyncInfo).
     *
     * @param bool $force Bypass the cache of the API and query the source now. Expensive: keep it
     *                    for refreshes asked by a user, not for scheduled synchronisations.
     * @return list<TrackingAccountSyncInfo>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/blacklists/get_blacklists
     */
    public function getSyncInfo(bool $force = false): array
    {
        $response = $this->call("GET", "/blacklists", ["info" => 1, "force" => $force ? 1 : null]);
        $result = [];
        foreach (Data::of($response->json())->dataList("Accounts") as $account) {
            $result[] = TrackingAccountSyncInfo::fromData($account);
        }
        return $result;
    }

    /**
     * Adds addresses to an unsubscribe list (sent in the body of the request, not in the URL).
     *
     * @param string|array<int, string> $emails Addresses (array, or string separated by ";").
     * @param string $trackingAccountId         Tracking account ("" = default account).
     * @return bool True when the addresses were added.
     * @throws OxiMailingException (400 "Invalid e-mail list." when no address is valid)
     * @see https://api.oximailing.com/doc/#/blacklists/post_blacklists
     */
    public function addEmails(string|array $emails, string $trackingAccountId = ""): bool
    {
        $this->callWithJson("POST", "/blacklists", ["Emails" => self::emailList($emails)], [
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ]);
        return true;
    }

    /**
     * Removes addresses from an unsubscribe list: these recipients can receive your emails again.
     *
     * @param string|array<int, string> $emails Addresses (array, or string separated by ";").
     * @param string $trackingAccountId         Tracking account ("" = default account).
     * @return bool True when the addresses were removed.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/blacklists/delete_blacklists
     */
    public function removeEmails(string|array $emails, string $trackingAccountId = ""): bool
    {
        $this->callWithJson("DELETE", "/blacklists", ["Emails" => self::emailList($emails)], [
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ]);
        return true;
    }

    /**
     * Adds an address to an unsubscribe list.
     *
     * Before 1.2.0 this method sent a misspelled parameter and always failed (HTTP 400).
     *
     * @param string $email             The address to add.
     * @param string $trackingAccountId (Optional) Tracking account ("" = default account).
     * @return bool                     True when the address was added.
     * @throws OxiMailingException
     */
    public function addEmailToBlacklist(string $email, string $trackingAccountId = ""): bool
    {
        return $this->addEmails([$email], $trackingAccountId);
    }

    /**
     * Removes an address from an unsubscribe list.
     *
     * Before 1.2.0 this method sent a misspelled parameter and always failed (HTTP 400).
     *
     * @param string $email             The address to remove.
     * @param string $trackingAccountId (Optional) Tracking account ("" = default account).
     * @return bool                     True when the address was removed.
     * @throws OxiMailingException
     */
    public function deleteEmailInBlacklist(string $email, string $trackingAccountId = ""): bool
    {
        return $this->removeEmails([$email], $trackingAccountId);
    }
}
