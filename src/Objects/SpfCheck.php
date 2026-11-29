<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Result of the SPF checker (ToolsAPI::checkSpf()): syntax and validity of the SPF record of
 * any domain (RFC 7208).
 *
 * @see https://api.oximailing.com/doc/#/tools/get_tools_checkspf
 */
class SpfCheck extends ApiObject
{
    private string $spf = "";
    private string $result = "";
    /** @var list<string> */
    private array $errors = [];
    /** @var list<string> */
    private array $notices = [];

    protected function hydrate(Data $data): void
    {
        $this->spf = $data->string("SPF");
        $this->result = $data->string("Result");
        $this->errors = $data->stringList("Errors");
        $this->notices = $data->stringList("Notices");
    }

    /** SPF record found ("" if none). */
    public function getSpf(): string
    {
        return $this->spf;
    }

    /** "OK" or "KO". */
    public function getResult(): string
    {
        return $this->result;
    }

    public function isValid(): bool
    {
        return str_starts_with(strtoupper($this->result), "OK");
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
