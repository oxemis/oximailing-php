<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A domain name bought through OxiMailing, fully managed (and authenticated) by our team.
 *
 * @see https://api.oximailing.com/doc/#/domains/get_domains_reserved
 */
class ReservedDomain extends ApiObject
{
    private string $domain = "";
    private string $emailRedirection = "";
    private string $webRedirection = "";
    private ?DateTime $createdAt = null;
    private ?DateTime $expirationDate = null;
    private bool $ready = false;

    protected function hydrate(Data $data): void
    {
        $this->domain = $data->string("Domain");
        $this->emailRedirection = $data->string("EmailRedirection");
        $this->webRedirection = $data->string("WebRedirection");
        $this->createdAt = $data->instant("CreatedAt");
        $this->expirationDate = $data->instant("ExpirationDate");
        $this->ready = $data->bool("Ready");
    }

    /** Domain name. */
    public function getDomain(): string
    {
        return $this->domain;
    }

    public function setDomain(?string $domain): void
    {
        $this->domain = $domain ?? "";
    }

    /** Address where the messages sent to "contact@[domain]" are redirected. */
    public function getEmailRedirection(): string
    {
        return $this->emailRedirection;
    }

    public function setEmailRedirection(?string $emailRedirection): void
    {
        $this->emailRedirection = $emailRedirection ?? "";
    }

    /** URL where the visitors of https://[domain] are redirected. */
    public function getWebRedirection(): string
    {
        return $this->webRedirection;
    }

    public function setWebRedirection(?string $webRedirection): void
    {
        $this->webRedirection = $webRedirection ?? "";
    }

    /** Creation date of the domain (null if unknown). */
    public function getCreatedAt(): ?DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void
    {
        $this->createdAt = Data::parseInstant($createdAt);
    }

    /** Expiration date of the domain (null if unknown). */
    public function getExpirationDate(): ?DateTime
    {
        return $this->expirationDate;
    }

    public function setExpirationDate(?string $expirationDate): void
    {
        $this->expirationDate = Data::parseInstant($expirationDate);
    }

    /** True when the domain can be used (false while it is being created, or once it has expired). */
    public function isReady(): bool
    {
        return $this->ready;
    }

    public function setReady(?bool $ready): void
    {
        $this->ready = $ready ?? false;
    }
}
