<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing;

use Oxemis\OxiMailing\Components\BlacklistsAPI;
use Oxemis\OxiMailing\Components\BouncesAPI;
use Oxemis\OxiMailing\Components\CallbacksAPI;
use Oxemis\OxiMailing\Components\CloudAPI;
use Oxemis\OxiMailing\Components\ComplaintsAPI;
use Oxemis\OxiMailing\Components\DomainsAPI;
use Oxemis\OxiMailing\Components\HistoryAPI;
use Oxemis\OxiMailing\Components\ListsAPI;
use Oxemis\OxiMailing\Components\SendAPI;
use Oxemis\OxiMailing\Components\SendersAPI;
use Oxemis\OxiMailing\Components\ToolsAPI;
use Oxemis\OxiMailing\Components\TrackingAccountsAPI;
use Oxemis\OxiMailing\Components\TrackingAPI;
use Oxemis\OxiMailing\Components\UserAPI;
use Oxemis\OxiMailing\Http\Transport;

/**
 * API client for OxiMailing (https://api.oximailing.com/doc/).
 *
 * Every feature of the API is exposed by a component, available as a public property:
 *
 * - userAPI             : your account (credits, subscription, tracking accounts...)
 * - sendersAPI          : authorized senders
 * - domainsAPI          : authenticated domains, tracking links, SPF checks, reserved domains
 * - sendAPI             : send now or schedule a message, check the sending capacity, scheduled sendings
 * - listsAPI            : contact lists and their contacts
 * - blacklistsAPI       : unsubscribe lists (unsubscribed recipients, one per tracking account)
 * - bouncesAPI          : bounce list (invalid addresses)
 * - complaintsAPI       : spam complaints
 * - trackingAPI         : events, statistics and report URLs of tracked sendings
 * - trackingAccountsAPI : tracking accounts
 * - historyAPI          : sendings history and delivery logs
 * - callbacksAPI        : URL called when events are recorded
 * - cloudAPI            : files and campaigns stored on the OxiMailing cloud
 * - toolsAPI            : SPF and links checkers
 */
class OxiMailingClient
{
    private string $auth;
    private string $baseURL;
    private string $userAgent;
    private Transport $transport;

    public UserAPI $userAPI;
    public SendersAPI $sendersAPI;
    public DomainsAPI $domainsAPI;
    public BouncesAPI $bouncesAPI;
    public BlacklistsAPI $blacklistsAPI;
    public ComplaintsAPI $complaintsAPI;
    public SendAPI $sendAPI;
    public TrackingAPI $trackingAPI;
    public ListsAPI $listsAPI;
    public CloudAPI $cloudAPI;
    public CallbacksAPI $callbacksAPI;
    public HistoryAPI $historyAPI;
    public TrackingAccountsAPI $trackingAccountsAPI;
    public ToolsAPI $toolsAPI;

    /**
     * @param string $apiLogin    API login (create your API keys in your account: https://account.oxemis.com).
     * @param string $apiPassword API password.
     * @param array{
     *     base_url?: string,
     *     timeout?: int|float,
     *     connect_timeout?: int|float,
     *     max_retries?: int,
     *     user_agent?: string,
     *     handler?: callable|\GuzzleHttp\HandlerStack
     * } $options Optional settings:
     *   - base_url        : API URL (default https://api.oximailing.com).
     *   - timeout         : maximum duration of a request, in seconds (default 30).
     *   - connect_timeout : maximum duration of the connection, in seconds (default 10).
     *   - max_retries     : retries when the API answers HTTP 429 "too many requests" (default 3),
     *                       waiting for the delay given by the Retry-After header. The API accepts
     *                       10 requests per second and per IP address.
     *   - user_agent      : text appended to the User-Agent header (your application name and version).
     *   - handler         : Guzzle handler, for tests (e.g. a HandlerStack built on a MockHandler).
     * @throws \InvalidArgumentException when an option is unknown or invalid
     */
    public function __construct(string $apiLogin, string $apiPassword, array $options = [])
    {
        $this->auth = base64_encode($apiLogin . ":" . $apiPassword);
        $this->transport = new Transport($this->auth, $options);
        $this->baseURL = $this->transport->getBaseUrl();
        $this->userAgent = $this->transport->getUserAgent();

        $this->userAPI = new UserAPI($this);
        $this->sendersAPI = new SendersAPI($this);
        $this->domainsAPI = new DomainsAPI($this);
        $this->bouncesAPI = new BouncesAPI($this);
        $this->blacklistsAPI = new BlacklistsAPI($this);
        $this->complaintsAPI = new ComplaintsAPI($this);
        $this->sendAPI = new SendAPI($this);
        $this->trackingAPI = new TrackingAPI($this);
        $this->listsAPI = new ListsAPI($this);
        $this->cloudAPI = new CloudAPI($this);
        $this->callbacksAPI = new CallbacksAPI($this);
        $this->historyAPI = new HistoryAPI($this);
        $this->trackingAccountsAPI = new TrackingAccountsAPI($this);
        $this->toolsAPI = new ToolsAPI($this);
    }

    /** Base64 of "login:password" (the value of the HTTP Basic authorization, without the "Basic " prefix). */
    public function getAuth(): string
    {
        return $this->auth;
    }

    /** Base URL of the API. */
    public function getBaseURL(): string
    {
        return $this->baseURL;
    }

    /** User-Agent header sent with every request. */
    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * HTTP transport shared by all components.
     *
     * @internal
     */
    public function getTransport(): Transport
    {
        return $this->transport;
    }
}
