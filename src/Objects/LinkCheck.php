<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Check of one link of an HTML content (ToolsAPI::checkLinks()).
 *
 * @see https://api.oximailing.com/doc/#/tools/get_tools_checklinks
 */
class LinkCheck extends ApiObject
{
    private string $link = "";
    private bool $formatValid = false;
    private bool $linkAccessible = false;
    private string $scheme = "";
    private ?int $status = null;

    protected function hydrate(Data $data): void
    {
        $this->link = $data->string("Link");
        $this->formatValid = $data->bool("IsFormatValid");
        $this->linkAccessible = $data->bool("IsLinkAccessible");
        $this->scheme = $data->string("Scheme");
        $this->status = $data->nullableInt("Status");
    }

    /** The link. */
    public function getLink(): string
    {
        return $this->link;
    }

    /** True if the link has a valid format. */
    public function isFormatValid(): bool
    {
        return $this->formatValid;
    }

    /** True if the link works (only checked for HTTP and HTTPS links, always true for the others). */
    public function isLinkAccessible(): bool
    {
        return $this->linkAccessible;
    }

    /** Scheme of the URL ("https", "mailto"...). */
    public function getScheme(): string
    {
        return $this->scheme;
    }

    /** HTTP status returned by the link (null if not checked). */
    public function getStatus(): ?int
    {
        return $this->status;
    }
}
