<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A delivery log: the technical answer of the server of a recipient.
 *
 * @see https://api.oximailing.com/doc/#/history/get_history_logs
 */
class HistoryLog extends ApiObject
{
    private ?int $sendingId = null;
    private string $email = "";
    private ?DateTime $date = null;
    private string $log = "";

    protected function hydrate(Data $data): void
    {
        $this->sendingId = $data->nullableInt("SendingId");
        $this->email = $data->string("Email");
        $this->date = $data->instant("Date");
        $this->log = $data->string("Log");
    }

    /** ID of the sending, when known. */
    public function getSendingId(): ?int
    {
        return $this->sendingId;
    }

    /** Address of the recipient. */
    public function getEmail(): string
    {
        return $this->email;
    }

    /** Date and time of the log line. */
    public function getDate(): ?DateTime
    {
        return $this->date;
    }

    /** Log line (e.g. "to=<jane@example.com>, ... status=sent (250 OK)"). */
    public function getLog(): string
    {
        return $this->log;
    }
}
