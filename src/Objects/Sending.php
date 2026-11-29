<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;
use stdClass;

/**
 * Result of a sending (answer of POST /send).
 *
 * Each recipient is either accepted (getOK()), blocked because its address is invalid
 * (getInvalid()), or blocked because it is in your bounce list, your unsubscribe list or
 * our red lists (getFiltered()). Items are objects with the properties "Email" and "Token".
 *
 * @see https://api.oximailing.com/doc/#/send/post_send
 */
class Sending extends ApiObject
{
    private int $sendingId = 0;
    /** @var array<int, stdClass> */
    private array $filtered = [];
    /** @var array<int, stdClass> */
    private array $invalid = [];
    /** @var array<int, stdClass> */
    private array $OK = [];

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->int("SendingId");
        $blocked = $data->data("Blocked");
        $this->filtered = self::objects($blocked->raw("Filtered"));
        $this->invalid = self::objects($blocked->raw("Invalid"));
        $this->OK = self::objects($data->raw("OK"));
    }

    /**
     * ID of the sending, to follow it (events, statistics, report, history).
     * Sendings of the same campaign made less than one hour apart share the same ID
     * (see Message::setNewSending()). 0 when no recipient was accepted (see hasSendingId()).
     */
    public function getSendingId(): int
    {
        return $this->sendingId;
    }

    /** False when every recipient was blocked: nothing is sent and there is no sending ID. */
    public function hasSendingId(): bool
    {
        return $this->sendingId > 0;
    }

    protected function setSendingId(?int $sendingId): void
    {
        $this->sendingId = $sendingId ?? 0;
    }

    /**
     * Recipients blocked by the bounce list, the unsubscribe list or the red lists.
     *
     * @return array<int, stdClass> objects with the properties Email and Token
     */
    public function getFiltered(): array
    {
        return $this->filtered;
    }

    /**
     * @param array<int, stdClass>|null $filtered
     */
    protected function setFiltered(?array $filtered): void
    {
        $this->filtered = $filtered ?? [];
    }

    /**
     * Recipients blocked because their address is invalid.
     *
     * @return array<int, stdClass> objects with the properties Email and Token
     */
    public function getInvalid(): array
    {
        return $this->invalid;
    }

    /**
     * @param array<int, stdClass>|null $invalid
     */
    protected function setInvalid(?array $invalid): void
    {
        $this->invalid = $invalid ?? [];
    }

    /**
     * Accepted recipients.
     *
     * @return array<int, stdClass> objects with the properties Email and Token
     */
    public function getOK(): array
    {
        return $this->OK;
    }

    /**
     * @param array<int, stdClass>|null $ok
     */
    protected function setOK(?array $ok): void
    {
        $this->OK = $ok ?? [];
    }

    /**
     * Addresses of the accepted recipients.
     *
     * @return list<string>
     */
    public function getOKEmails(): array
    {
        return self::emails($this->OK);
    }

    /**
     * Addresses blocked by the bounce list, the unsubscribe list or the red lists.
     *
     * @return list<string>
     */
    public function getFilteredEmails(): array
    {
        return self::emails($this->filtered);
    }

    /**
     * Invalid addresses.
     *
     * @return list<string>
     */
    public function getInvalidEmails(): array
    {
        return self::emails($this->invalid);
    }

    /**
     * @return array<int, stdClass>
     */
    private static function objects(mixed $items): array
    {
        if (!is_array($items)) {
            return [];
        }
        $result = [];
        foreach ($items as $item) {
            $object = json_decode((string)json_encode($item));
            if ($object instanceof stdClass) {
                $result[] = $object;
            } elseif (is_string($item)) {
                $o = new stdClass();
                $o->Email = $item;
                $o->Token = "";
                $result[] = $o;
            }
        }
        return $result;
    }

    /**
     * @param array<int, stdClass> $items
     * @return list<string>
     */
    private static function emails(array $items): array
    {
        $result = [];
        foreach ($items as $item) {
            $email = Data::of($item)->string("Email");
            if ($email !== "") {
                $result[] = $email;
            }
        }
        return $result;
    }
}
