<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Http;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;
use Oxemis\OxiMailing\Configuration;
use Oxemis\OxiMailing\OxiMailingException;
use Psr\Http\Message\ResponseInterface;

/**
 * HTTP transport shared by every component of a client: one Guzzle client, authentication,
 * User-Agent, retries on HTTP 429 and conversion of every failure into OxiMailingException.
 *
 * @internal
 */
final class Transport
{
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_CONNECT_TIMEOUT = 10.0;
    public const DEFAULT_MAX_RETRIES = 3;

    /** Longest wait honoured for a Retry-After header, in seconds. */
    private const MAX_RETRY_DELAY = 30;

    private ClientInterface $http;

    private string $baseUrl;

    private int $maxRetries;

    private string $userAgent;

    /**
     * @param array<string, mixed> $options see OxiMailingClient::__construct()
     */
    public function __construct(string $authorization, array $options = [])
    {
        $known = ["base_url", "timeout", "connect_timeout", "max_retries", "user_agent", "handler"];
        foreach (array_keys($options) as $name) {
            if (!in_array($name, $known, true)) {
                throw new InvalidArgumentException("Unknown option '$name' (expected: " . implode(", ", $known) . ").");
            }
        }

        $baseUrl = $options["base_url"] ?? Configuration::MAIN_URL;
        if (!is_string($baseUrl) || $baseUrl === "") {
            throw new InvalidArgumentException("Option 'base_url' must be a non-empty string.");
        }
        $this->baseUrl = rtrim($baseUrl, "/");

        $timeout = $options["timeout"] ?? self::DEFAULT_TIMEOUT;
        $connectTimeout = $options["connect_timeout"] ?? self::DEFAULT_CONNECT_TIMEOUT;
        if (!is_int($timeout) && !is_float($timeout)) {
            throw new InvalidArgumentException("Option 'timeout' must be a number of seconds.");
        }
        if (!is_int($connectTimeout) && !is_float($connectTimeout)) {
            throw new InvalidArgumentException("Option 'connect_timeout' must be a number of seconds.");
        }

        $maxRetries = $options["max_retries"] ?? self::DEFAULT_MAX_RETRIES;
        if (!is_int($maxRetries) || $maxRetries < 0) {
            throw new InvalidArgumentException("Option 'max_retries' must be a positive integer or 0.");
        }
        $this->maxRetries = $maxRetries;

        $this->userAgent = Configuration::USER_AGENT . Configuration::WRAPPER_VERSION . " (PHP " . PHP_VERSION . ")";
        $suffix = $options["user_agent"] ?? "";
        if (!is_string($suffix)) {
            throw new InvalidArgumentException("Option 'user_agent' must be a string.");
        }
        if (trim($suffix) !== "") {
            $this->userAgent .= " " . trim($suffix);
        }

        $config = [
            "timeout" => (float)$timeout,
            "connect_timeout" => (float)$connectTimeout,
            "http_errors" => false,
            "headers" => [
                "User-Agent" => $this->userAgent,
                "Authorization" => "Basic " . $authorization,
                "Accept" => "application/json",
            ],
        ];
        if (isset($options["handler"])) {
            if (!is_callable($options["handler"])) {
                throw new InvalidArgumentException("Option 'handler' must be a Guzzle handler (callable or HandlerStack).");
            }
            $config["handler"] = $options["handler"];
        }

        $this->http = new GuzzleClient($config);
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    /**
     * Sends a request and returns the successful answer.
     *
     * @param string $method HTTP verb
     * @param string $path   route, starting with "/"
     * @param array<string, mixed> $query query parameters (null values are dropped, booleans become "1"/"0")
     * @param array<string, mixed> $options Guzzle options: body, headers, form_params, multipart
     * @throws OxiMailingException
     */
    public function send(string $method, string $path, array $query = [], array $options = []): ApiResponse
    {
        $query = self::normalizeParameters($query);
        if (!empty($query)) {
            $options["query"] = $query;
        }
        if (isset($options["form_params"]) && is_array($options["form_params"])) {
            /** @var array<string, mixed> $form */
            $form = $options["form_params"];
            $options["form_params"] = self::normalizeParameters($form);
        }

        $attempt = 0;
        while (true) {
            try {
                $response = $this->http->request($method, $this->baseUrl . $path, $options);
            } catch (GuzzleException $e) {
                throw new OxiMailingException("Network error calling the OxiMailing API: " . $e->getMessage(), 0, $e);
            }

            $status = $response->getStatusCode();
            if ($status === 429 && $attempt < $this->maxRetries) {
                $attempt++;
                $this->wait($response, $attempt);
                continue;
            }

            $body = (string)$response->getBody();
            if ($status < 200 || $status > 299) {
                throw OxiMailingException::fromResponse($status, $body, $response->getReasonPhrase());
            }

            return new ApiResponse($status, $response->getHeaders(), $body);
        }
    }

    /**
     * Drops null values and converts booleans to "1"/"0" (Guzzle would do the same for true, but
     * would drop nothing). Callers needing "true"/"false" (Cloud) pass strings.
     *
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>
     */
    public static function normalizeParameters(array $parameters): array
    {
        $result = [];
        foreach ($parameters as $name => $value) {
            if (is_null($value)) {
                continue;
            }
            if (is_bool($value)) {
                $value = $value ? "1" : "0";
            }
            $result[$name] = $value;
        }
        return $result;
    }

    private function wait(ResponseInterface $response, int $attempt): void
    {
        $delay = $attempt;
        $header = trim($response->getHeaderLine("Retry-After"));
        if ($header !== "") {
            if (is_numeric($header)) {
                $delay = (int)ceil((float)$header);
            } else {
                $date = strtotime($header);
                if ($date !== false) {
                    $delay = $date - time();
                }
            }
        }
        $delay = max(0, min(self::MAX_RETRY_DELAY, $delay));
        if ($delay > 0) {
            sleep($delay);
        }
    }
}
