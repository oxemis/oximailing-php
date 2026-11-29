<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * A domain registered on your account (fully authenticated or not).
 *
 * @see https://api.oximailing.com/doc/#/domains/get_domains
 */
class Domain extends ApiObject
{
    private string $domain = "";
    private string $documentation = "";
    private bool $spfValid = false;
    private bool $dkimValid = false;
    private bool $trckValid = false;
    private bool $dmarcValid = false;
    /** @var array<array-key, mixed>|null */
    private ?array $authDetail = null;

    protected function hydrate(Data $data): void
    {
        $this->domain = $data->string("Domain");
        $this->documentation = $data->string("Documentation");
        $this->spfValid = $data->bool("SPF_valid");
        $this->dkimValid = $data->bool("DKIM_valid");
        $this->trckValid = $data->bool("TRCK_valid");
        $this->dmarcValid = $data->bool("DMARC_valid");
        $this->authDetail = $data->nullableArray("Auth_detail");
    }

    /** Domain name. */
    public function getDomain(): string
    {
        return $this->domain;
    }

    protected function setDomain(?string $domain): void
    {
        $this->domain = $domain ?? "";
    }

    /** URL of the authentication guide of the domain (in the language asked with $lng). */
    public function getDocumentation(): string
    {
        return $this->documentation;
    }

    protected function setDocumentation(?string $documentation): void
    {
        $this->documentation = $documentation ?? "";
    }

    /** True if the SPF record is valid. */
    public function isSpfValid(): bool
    {
        return $this->spfValid;
    }

    protected function setSpfValid(?bool $spfValid): void
    {
        $this->spfValid = $spfValid ?? false;
    }

    /** True if the DKIM key is valid. */
    public function isDkimValid(): bool
    {
        return $this->dkimValid;
    }

    protected function setDkimValid(?bool $dkimValid): void
    {
        $this->dkimValid = $dkimValid ?? false;
    }

    /** True if the customization of the tracking links is valid. */
    public function isTrckValid(): bool
    {
        return $this->trckValid;
    }

    protected function setTrckValid(?bool $trckValid): void
    {
        $this->trckValid = $trckValid ?? false;
    }

    /** True if the DMARC record is valid. */
    public function isDmarcValid(): bool
    {
        return $this->dmarcValid;
    }

    protected function setDmarcValid(?bool $dmarcValid): void
    {
        $this->dmarcValid = $dmarcValid ?? false;
    }

    /**
     * Technical details of the authentication, to automate it ("Auth_detail" of the API).
     * Main keys: "SPF", "DKIM", "TRCK", "DMARC". For example:
     * - ["SPF"]["SPF_expectedvalue"]: value the SPF record must contain;
     * - ["DKIM"]["DKIM_selector"], ["DKIM"]["DKIM_expectedkey"]: DKIM record to create;
     * - ["TRCK"]["TRCK_dns_redirectto"]: target of the CNAME of the tracking links (dns method),
     *   ["TRCK"]["TRCK_https"], ["TRCK"]["TRCK_url_click"|"TRCK_url_open"|"TRCK_url_unsub"],
     *   ["TRCK"]["TRCK_files_archives"]: scripts to upload (files method);
     * - "*_lastcheck" / "*_lastcheck_ok": dates of the last checks.
     * Null if the API did not send it.
     *
     * @return array<array-key, mixed>|null
     */
    public function getAuthDetail(): ?array
    {
        return $this->authDetail;
    }
}
