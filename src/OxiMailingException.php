<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing;

use Exception;
use Throwable;

/**
 * The only exception thrown by this library.
 *
 * - For an error returned by the API, getCode() and getHttpStatus() hold the HTTP status
 *   (400, 401, 403, 404, 406, 413, 429, 500...) and getMessage() the message of the API.
 *   Some errors carry a machine-readable reason (getReason()) and details (getDetails()),
 *   for example REASON_DATA_QUALITY or REASON_UNKNOWN_MERGE_FIELDS on /send.
 * - For a network error (DNS, timeout, connection refused), getCode() is 0, getHttpStatus()
 *   is null and getPrevious() holds the original exception.
 * - For an answer that is not valid JSON, getCode() is CODE_INVALID_JSON (666, historical value).
 */
class OxiMailingException extends Exception
{
    /** /send refused the sending because too many recipients are invalid or filtered (HTTP 406). */
    public const REASON_DATA_QUALITY = "DATA_QUALITY";

    /** /send refused the sending: merge fields of the message are missing in recipients' MetaData (HTTP 400). */
    public const REASON_UNKNOWN_MERGE_FIELDS = "UNKNOWN_MERGE_FIELDS";

    /** Code used when the API answers something that is not valid JSON. */
    public const CODE_INVALID_JSON = 666;

    private ?string $reason;

    private mixed $details;

    private ?int $httpStatus;

    private ?string $responseBody;

    public function __construct(
        string $message = "",
        int $code = 0,
        ?Throwable $previous = null,
        ?string $reason = null,
        mixed $details = null,
        ?int $httpStatus = null,
        ?string $responseBody = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->reason = $reason;
        $this->details = $details;
        $this->httpStatus = $httpStatus;
        $this->responseBody = $responseBody;
    }

    /**
     * Builds the exception from an error answer of the API ({"Code", "Message", "Reason"?, "Details"?}).
     *
     * @internal
     */
    public static function fromResponse(int $httpStatus, string $body, string $reasonPhrase = ""): self
    {
        $message = "";
        $reason = null;
        $details = null;

        $json = json_decode($body, true);
        if (is_array($json)) {
            foreach ($json as $key => $value) {
                switch (strtolower((string)$key)) {
                    case "message":
                        $message = is_scalar($value) ? (string)$value : "";
                        break;
                    case "reason":
                        $reason = is_scalar($value) ? (string)$value : null;
                        break;
                    case "details":
                        $details = $value;
                        break;
                }
            }
        }

        if ($message === "") {
            $message = $reasonPhrase !== "" ? $reasonPhrase : "HTTP error " . $httpStatus;
        }

        return new self($message, $httpStatus, null, $reason, $details, $httpStatus, $body);
    }

    /**
     * Machine-readable reason of the error, when the API gives one (see the REASON_* constants;
     * 401 errors may also carry one, for example "TOKEN_INVALID"). Null otherwise.
     */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    /**
     * Details given by the API with the error, decoded from JSON (null if none).
     * - REASON_UNKNOWN_MERGE_FIELDS: list of ["Field" => string, "MissingFor" => int].
     * - REASON_DATA_QUALITY: summary of the rejected addresses.
     */
    public function getDetails(): mixed
    {
        return $this->details;
    }

    /** HTTP status of the answer, or null for a network error. */
    public function getHttpStatus(): ?int
    {
        return $this->httpStatus;
    }

    /** Raw body of the answer, or null for a network error. */
    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }

    /**
     * True if no answer was received from the API (DNS error, timeout, connection refused...).
     * The original error is available with getPrevious().
     *
     * @return bool
     */
    public function isNetworkError(): bool
    {
        return $this->getHttpStatus() === null && $this->getPrevious() instanceof \GuzzleHttp\Exception\GuzzleException;
    }
}
