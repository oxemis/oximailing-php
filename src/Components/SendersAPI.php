<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\SenderList;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Authorized senders. To send from an address, it must be a validated sender (or belong to
 * an authenticated domain, see DomainsAPI). When you add an address, a validation email is
 * sent to it; the address stays "pending" until the link of this email is clicked.
 *
 * @see https://api.oximailing.com/doc/#/senders
 */
class SendersAPI extends Component
{
    public const LANGUAGE_EN = "en";
    public const LANGUAGE_FR = "fr";

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the validated and pending senders in one call.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/senders/get_senders
     */
    public function getSenders(): SenderList
    {
        return SenderList::fromData(Data::of($this->call("GET", "/senders")->json()));
    }

    /**
     * Gets the addresses that can be used as sender.
     *
     * @return array<int, string> List of validated senders (empty if none).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/senders/get_senders
     */
    public function getValidatedSenders(): array
    {
        return $this->getSenders()->getValidated();
    }

    /**
     * Gets the addresses waiting for validation.
     *
     * @return array<int, string> List of pending senders (empty if none).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/senders/get_senders
     */
    public function getPendingSenders(): array
    {
        return $this->getSenders()->getPending();
    }

    /**
     * Adds a sender. A validation email is sent to the address: it becomes a validated sender
     * once the link of this email is clicked.
     *
     * @param string $email    Address to add.
     * @param string $language Language of the validation email: LANGUAGE_EN ("en", default) or LANGUAGE_FR ("fr").
     * @return bool True when the address was added and is pending validation.
     * @throws OxiMailingException (400 when the address is invalid)
     * @see https://api.oximailing.com/doc/#/senders/post_senders
     */
    public function addSender(string $email, string $language = "en"): bool
    {
        $this->callWithForm("POST", "/senders", ["email" => $email, "lng" => $language]);
        return true;
    }

    /**
     * Removes a sender.
     *
     * @param string $email Address to remove.
     * @return bool True when the address was removed.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/senders/delete_senders
     */
    public function deleteSender(string $email): bool
    {
        // The API reads this parameter from the query string only for DELETE.
        $this->call("DELETE", "/senders", ["email" => $email]);
        return true;
    }
}
