<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * SPF check of one of your domains for OxiMailing (DomainsAPI::checkSpf()): the record must
 * be valid and include OxiMailing.
 *
 * @see https://api.oximailing.com/doc/#/domains/get_domains_checkspf
 */
class DomainSpfCheck extends ApiObject
{
    private string $domain = "";
    private string $spfValue = "";
    private string $result = "";
    private string $detail = "";
    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $notices = [];

    protected function hydrate(Data $data): void
    {
        $this->domain = $data->string("Domain");
        $this->spfValue = $data->string("SPF_Value");
        $this->result = $data->string("Result");
        $this->detail = $data->string("Detail");
        $this->errors = $data->stringList("Errors");
        $this->notices = $data->stringList("Notices");
    }

    /** Domain checked. */
    public function getDomain(): string
    {
        return $this->domain;
    }

    /** SPF record found. */
    public function getSpfValue(): string
    {
        return $this->spfValue;
    }

    /** "OK", "OK (with notices)" or "KO". */
    public function getResult(): string
    {
        return $this->result;
    }

    /** True when the SPF record is valid and prepared for OxiMailing. */
    public function isValid(): bool
    {
        return str_starts_with(strtoupper($this->result), "OK");
    }

    /** Explanation of the result (e.g. "SPF is valid but not prepared for OxiMailing"). */
    public function getDetail(): string
    {
        return $this->detail;
    }

    /** @return list<string> errors found */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @return list<string> warnings that don't make the record invalid */
    public function getNotices(): array
    {
        return $this->notices;
    }
}
