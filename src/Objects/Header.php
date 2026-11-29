<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

/**
 * A custom header added to a message (Message::addCustomHeader()).
 */
class Header
{
    /** @var string header name */
    private string $name = "";

    /** @var string header value */
    private string $value = "";

    /** Header name (usually starting with "X-"). */
    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /** Header value. */
    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): void
    {
        $this->value = $value;
    }
}
