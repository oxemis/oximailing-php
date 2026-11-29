<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\User;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Your OxiMailing account.
 *
 * @see https://api.oximailing.com/doc/#/user
 */
class UserAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets information about your account: company name, credits and their validity,
     * subscription, daily limit, features of the API, tracking accounts, SMTP access,
     * scheduled maintenance.
     *
     * @return User Current user information.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/user/get_user
     */
    public function getUser(): User
    {
        return User::fromData(Data::of($this->call("GET", "/user")->json()));
    }
}
