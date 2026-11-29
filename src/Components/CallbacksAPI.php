<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\Callback;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Callbacks: a URL of your system that OxiMailing calls when events are recorded (one per
 * tracking account).
 *
 * Your URL must answer "OK" with HTTP 200 when it is called with "test=1", and when it receives
 * a posted file "data.json" holding the events (same structure as the "data" part of
 * TrackingAPI::getEvents()).
 *
 * @see https://api.oximailing.com/doc/#/callbacks
 */
class CallbacksAPI extends Component
{
    /** Minimum interval between two calls of the callback, in seconds. */
    public const MIN_INTERVAL = 300;

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the callback of a tracking account.
     *
     * @param string $trackingAccountId Tracking account ("" = default account).
     * @return Callback|null Null when no callback is set.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/callbacks/get_callbacks
     */
    public function getCallback(string $trackingAccountId = ""): ?Callback
    {
        $json = $this->call("GET", "/callbacks", [
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ])->json();
        return is_array($json) ? Callback::fromData(Data::of($json)) : null;
    }

    /**
     * Sets the callback of a tracking account. The API calls the URL in test mode first:
     * it must answer "OK".
     *
     * @param string $url               Your URL.
     * @param int|null $minInterval     Minimum time between two calls, in seconds (300 at least;
     *                                  null: default of the API).
     * @param string $trackingAccountId Tracking account ("" = default account).
     * @return bool True when the callback was set.
     * @throws OxiMailingException (400 when the URL is invalid or does not answer "OK")
     * @see https://api.oximailing.com/doc/#/callbacks/post_callbacks
     */
    public function setCallback(string $url, ?int $minInterval = null, string $trackingAccountId = ""): bool
    {
        $this->callWithForm("POST", "/callbacks", [
            "url" => $url,
            "mininterval" => $minInterval,
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ]);
        return true;
    }

    /**
     * Removes the callback of a tracking account.
     *
     * @param string $trackingAccountId Tracking account ("" = default account).
     * @return bool True when the callback was removed.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/callbacks/delete_callbacks
     */
    public function deleteCallback(string $trackingAccountId = ""): bool
    {
        $this->call("DELETE", "/callbacks", [
            "trackingaccountid" => $trackingAccountId !== "" ? $trackingAccountId : null,
        ]);
        return true;
    }
}
