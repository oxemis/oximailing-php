<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use DateTimeInterface;
use Exception;
use InvalidArgumentException;
use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\CapacityCheck;
use Oxemis\OxiMailing\Objects\Message;
use Oxemis\OxiMailing\Objects\ScheduledSending;
use Oxemis\OxiMailing\Objects\Sending;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Sending of messages: send now or schedule, check the sending capacity, manage the
 * scheduled sendings.
 *
 * @see https://api.oximailing.com/doc/#/send
 */
class SendAPI extends Component
{
    /**
     * @param OxiMailingClient $apiClient
     */
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Sends a message (now, or at its scheduled date).
     *
     * Each call is followed by a pause of one second on the API side: send many recipients per
     * message, or several messages with sendMultiple(), rather than one call per email.
     *
     * Errors worth handling (OxiMailingException):
     * - 400 with getReason() === OxiMailingException::REASON_UNKNOWN_MERGE_FIELDS: {{fields}} of
     *   the message are missing in the MetaData of recipients (getDetails() says which ones);
     * - 403: sender not validated, CC/BCC filtered, option reserved to premium accounts...;
     * - 406 with getReason() === OxiMailingException::REASON_DATA_QUALITY: too many invalid
     *   or filtered recipients, the sending is refused;
     * - 413: message too large.
     *
     * @param Message $message The Message you want to send.
     * @return Sending         Result: sending ID, accepted and blocked recipients.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/send/post_send
     */
    public function send(Message $message): Sending
    {
        return $this->sendJSON(self::encodeJson(self::messageToArray($message)));
    }

    /**
     * Sends several messages in one call (one sending each). The API checks them all before
     * sending any: if one is refused, none is sent.
     *
     * @param array<int, Message> $messages
     * @return list<Sending> One result per message, in the same order.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/send/post_send
     */
    public function sendMultiple(array $messages): array
    {
        if (empty($messages)) {
            return [];
        }
        $payload = [];
        foreach ($messages as $message) {
            $payload[] = self::messageToArray($message);
        }
        return $this->sendJSONMultiple(self::encodeJson($payload));
    }

    /**
     * Sends a message given as its JSON representation.
     * When the JSON holds several sendings (an array), the result of the first one is returned:
     * use sendJSONMultiple() to get all of them.
     *
     * @param string $JSONMessage The JSON representation of the message you want to send (see https://api.oximailing.com/doc/#/send/post_send).
     * @return Sending            Result: sending ID, accepted and blocked recipients.
     * @throws OxiMailingException
     */
    public function sendJSON(string $JSONMessage): Sending
    {
        $results = $this->sendJSONMultiple($JSONMessage);
        if (empty($results)) {
            throw new OxiMailingException("Empty answer from API to /send.");
        }
        return $results[0];
    }

    /**
     * Sends one or several sendings given as JSON (an object or an array of objects).
     *
     * @return list<Sending> One result per sending.
     * @throws OxiMailingException
     */
    public function sendJSONMultiple(string $JSONMessage): array
    {
        $response = $this->call("POST", "/send", [], [
            "body" => $JSONMessage,
            "headers" => ["Content-Type" => "application/json"],
        ]);
        $json = $response->json();
        if (!is_array($json)) {
            return [];
        }
        if (array_is_list($json)) {
            $results = [];
            foreach (Data::listOf($json) as $item) {
                $results[] = Sending::fromData($item);
            }
            return $results;
        }
        return [Sending::fromData(Data::of($json))];
    }

    /**
     * Checks whether a sending will be possible, without sending anything: nothing is reserved
     * and no credit is consumed. Checks the available volume (subscription of the period and
     * credits, minus what is already sent or scheduled), the maximum per sending and the daily quota.
     *
     * @param int $nbMails                       Number of emails you intend to send.
     * @param DateTimeInterface|null $sendingDate Planned date (null: immediate sending; 90 days ahead at most).
     * @throws OxiMailingException (400 for a non-positive number or an invalid date)
     * @see https://api.oximailing.com/doc/#/send/post_send_check
     */
    public function checkCapacity(int $nbMails, ?DateTimeInterface $sendingDate = null): CapacityCheck
    {
        return $this->checkCapacities([["nbMails" => $nbMails, "date" => $sendingDate]]);
    }

    /**
     * Checks several planned sendings at once. They are evaluated one after another and see each
     * other: two sendings of 600 emails against a quota of 1000 per day make the second one fail.
     *
     * @param array<int, array{nbMails: int, date?: DateTimeInterface|null}> $plannings
     * @throws OxiMailingException
     * @throws InvalidArgumentException when $plannings is empty
     * @see https://api.oximailing.com/doc/#/send/post_send_check
     */
    public function checkCapacities(array $plannings): CapacityCheck
    {
        if (empty($plannings)) {
            throw new InvalidArgumentException("At least one sending to check is required.");
        }
        $payload = [];
        foreach ($plannings as $planning) {
            $item = ["NbMails" => $planning["nbMails"]];
            $date = self::formatDate($planning["date"] ?? null);
            if (!is_null($date)) {
                $item["ScheduledDateTime"] = $date;
            }
            $payload[] = $item;
        }
        $response = $this->callWithJson("POST", "/send/check", count($payload) === 1 ? $payload[0] : $payload);
        return CapacityCheck::fromData(Data::of($response->json()));
    }

    /**
     * Gets the scheduled sendings that are not sent yet.
     *
     * @return array<int, ScheduledSending>|null List of scheduled sendings, or null if none.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/send/get_scheduled
     */
    public function getScheduled(): ?array
    {
        $json = $this->call("GET", "/scheduled")->json();
        if (is_null($json)) {
            return null;
        }
        $list = [];
        foreach (Data::listOf($json) as $sending) {
            $list[] = ScheduledSending::fromData($sending);
        }
        return empty($list) ? null : $list;
    }

    /**
     * Cancels a scheduled sending.
     *
     * @param int $sendingID The ID of the sending you want to cancel.
     * @return bool True when the sending was cancelled.
     * @throws OxiMailingException (404 when the sending is not found)
     * @see https://api.oximailing.com/doc/#/send/delete_scheduled
     */
    public function deleteScheduled(int $sendingID): bool
    {
        $this->call("DELETE", "/scheduled", ["sendingid" => $sendingID]);
        return true;
    }

    /**
     * @return array<string, mixed>
     * @throws OxiMailingException
     */
    private static function messageToArray(Message $message): array
    {
        try {
            return $message->jsonSerialize();
        } catch (OxiMailingException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new OxiMailingException($e->getMessage(), 0, $e);
        }
    }
}
