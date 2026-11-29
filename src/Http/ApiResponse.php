<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Http;

use Oxemis\OxiMailing\OxiMailingException;

/**
 * Successful answer of the API (2xx): status, headers and raw body.
 */
final class ApiResponse
{
    /** @var array<string, string> headers indexed by lower-cased name (values joined with ", ") */
    private array $headers = [];

    /**
     * @param array<array-key, array<string>> $headers
     */
    public function __construct(
        private readonly int $statusCode,
        array $headers,
        private readonly string $body
    ) {
        foreach ($headers as $name => $values) {
            $this->headers[strtolower((string)$name)] = implode(", ", $values);
        }
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /** Value of a header (case-insensitive name), or null if absent. */
    public function getHeader(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** @return array<string, string> headers indexed by lower-cased name */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /** Raw body (binary for file downloads). */
    public function getBody(): string
    {
        return $this->body;
    }

    /** True for a 204 or an empty body. */
    public function isEmpty(): bool
    {
        return $this->statusCode === 204 || trim($this->body) === "";
    }

    /**
     * Decodes the JSON body. Objects become associative arrays (or stdClass with $assoc = false).
     * An empty answer (204) gives null. A valid but "empty" JSON value ([], 0, false) is returned as is.
     *
     * @throws OxiMailingException when the body is not valid JSON (code 666)
     */
    public function json(bool $assoc = true): mixed
    {
        if ($this->isEmpty()) {
            return null;
        }
        $decoded = json_decode($this->body, $assoc, 512, JSON_BIGINT_AS_STRING);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new OxiMailingException(
                "Invalid JSON answer from API : " . $this->body,
                OxiMailingException::CODE_INVALID_JSON,
                null,
                null,
                null,
                $this->statusCode,
                $this->body
            );
        }
        return $decoded;
    }
}
