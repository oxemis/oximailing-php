<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use DateTimeInterface;
use JsonException;
use Oxemis\OxiMailing\Http\ApiResponse;
use Oxemis\OxiMailing\Http\Transport;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Base class of the components. All components of a client share its HTTP transport.
 */
abstract class Component
{
    private Transport $transport;

    /**
     * @param OxiMailingClient $apiClient
     */
    public function __construct(OxiMailingClient $apiClient)
    {
        $this->transport = $apiClient->getTransport();
    }

    /**
     * Historical low-level call, kept for subclasses written for version 1.x.
     *
     * @param string $verb                       HTTP Verb (GET POST DELETE...)
     * @param string $route                      Subroute of the component (/user for example)
     * @param array<string, mixed>|null $parameters HTTP query parameters
     * @param string|null $body                  Raw body (sent as JSON)
     * @return mixed Decoded JSON (stdClass objects), or null for a 204 / empty answer
     * @throws OxiMailingException
     */
    protected function request(string $verb, string $route, ?array $parameters = null, ?string $body = null)
    {
        $options = [];
        if (!is_null($body)) {
            $options["body"] = $body;
            $options["headers"] = ["Content-Type" => "application/json"];
        }
        return $this->transport->send($verb, $route, $parameters ?? [], $options)->json(false);
    }

    /**
     * Sends a request with query parameters only.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed> $options Guzzle options
     * @throws OxiMailingException
     */
    protected function call(string $verb, string $route, array $query = [], array $options = []): ApiResponse
    {
        return $this->transport->send($verb, $route, $query, $options);
    }

    /**
     * Sends a JSON body (Content-Type: application/json).
     *
     * @param array<string, mixed> $query
     * @throws OxiMailingException
     */
    protected function callWithJson(string $verb, string $route, mixed $payload, array $query = []): ApiResponse
    {
        return $this->transport->send($verb, $route, $query, [
            "body" => self::encodeJson($payload),
            "headers" => ["Content-Type" => "application/json"],
        ]);
    }

    /**
     * Sends a form body (application/x-www-form-urlencoded).
     *
     * @param array<string, mixed> $form
     * @param array<string, mixed> $query
     * @throws OxiMailingException
     */
    protected function callWithForm(string $verb, string $route, array $form, array $query = []): ApiResponse
    {
        return $this->transport->send($verb, $route, $query, ["form_params" => $form]);
    }

    /**
     * Sends a multipart/form-data body.
     *
     * @param list<array{name: string, contents: string, filename?: string, headers?: array<string, string>}> $parts
     * @param array<string, mixed> $query
     * @throws OxiMailingException
     */
    protected function callWithMultipart(string $verb, string $route, array $parts, array $query = []): ApiResponse
    {
        return $this->transport->send($verb, $route, $query, ["multipart" => $parts]);
    }

    /**
     * Encodes a payload as JSON (UTF-8, unescaped slashes).
     *
     * @throws OxiMailingException when the payload can't be encoded (invalid UTF-8...)
     */
    protected static function encodeJson(mixed $payload): string
    {
        try {
            return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new OxiMailingException("Unable to encode the request as JSON: " . $e->getMessage(), 0, $e);
        }
    }

    /** Formats a date for the API (RFC 3339). */
    protected static function formatDate(?DateTimeInterface $date): ?string
    {
        return is_null($date) ? null : $date->format(DateTimeInterface::RFC3339);
    }

    /**
     * Normalizes a list of e-mail addresses (array or "a;b" string) into a list of trimmed, non-empty strings.
     *
     * @param string|array<int|string, string> $emails
     * @return list<string>
     */
    protected static function emailList(string|array $emails): array
    {
        if (is_string($emails)) {
            $emails = explode(";", $emails);
        }
        $result = [];
        foreach ($emails as $email) {
            $email = trim($email);
            if ($email !== "") {
                $result[] = $email;
            }
        }
        return $result;
    }

    /**
     * Normalizes a list of sending IDs ("1,2", 1 or [1, 2]) into "1,2".
     *
     * @param int|string|array<int|string, int|string> $sendingIds
     */
    protected static function idList(int|string|array $sendingIds): string
    {
        if (is_int($sendingIds)) {
            return (string)$sendingIds;
        }
        if (is_string($sendingIds)) {
            $sendingIds = explode(",", $sendingIds);
        }
        $result = [];
        foreach ($sendingIds as $id) {
            $id = trim((string)$id);
            if ($id !== "") {
                $result[] = $id;
            }
        }
        return implode(",", $result);
    }
}
