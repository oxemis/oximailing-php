<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\TrackingAccount;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Tracking accounts. Each one has its own unsubscribe list and records its own events.
 *
 * @see https://api.oximailing.com/doc/#/tracking/get_trackingaccounts
 */
class TrackingAccountsAPI extends Component
{
    /** Maximum length of a caption. */
    public const CAPTION_MAX_LENGTH = 25;

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets your tracking accounts.
     *
     * @return list<TrackingAccount>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/tracking/get_trackingaccounts
     */
    public function getTrackingAccounts(): array
    {
        $result = [];
        foreach (Data::listOf($this->call("GET", "/trackingaccounts")->json()) as $account) {
            $result[] = TrackingAccount::fromData($account);
        }
        return $result;
    }

    /**
     * Gives an internal caption to a tracking account (never shown to your recipients).
     *
     * @param string $trackingAccountId ID of the tracking account.
     * @param string $caption           New caption (25 characters at most; "" removes it).
     * @return bool True when the caption was changed.
     * @throws OxiMailingException (400 when the tracking account is unknown)
     * @see https://api.oximailing.com/doc/#/tracking/post_trackingaccounts
     */
    public function renameTrackingAccount(string $trackingAccountId, string $caption): bool
    {
        $this->callWithForm("POST", "/trackingaccounts", [
            "trackingaccountid" => $trackingAccountId,
            "caption" => $caption,
        ]);
        return true;
    }
}
