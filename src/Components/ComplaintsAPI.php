<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\Complaint;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Spam complaints: notifications sent by the email operators when recipients click on
 * "report spam". These addresses are blocked for your next sendings (contact the support
 * to remove one).
 *
 * @see https://api.oximailing.com/doc/#/complaints
 */
class ComplaintsAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the spam complaints received on your emails.
     *
     * @return array<int, Complaint>|null List of complaints, or null if none.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/complaints/get_complaints
     */
    public function getComplaints(): ?array
    {
        $json = $this->call("GET", "/complaints")->json();
        if (is_null($json)) {
            return null;
        }
        $list = [];
        foreach (Data::listOf($json) as $complaint) {
            $list[] = Complaint::fromData($complaint);
        }
        return empty($list) ? null : $list;
    }
}
