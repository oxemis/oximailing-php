<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Oxemis\OxiMailing\OxiMailingClient;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Base of the tests: a client whose requests go to a MockHandler (no network).
 */
abstract class ApiTestCase extends TestCase
{
    protected MockHandler $mock;

    /** @var list<array{request: RequestInterface}> */
    protected array $history = [];

    protected OxiMailingClient $client;

    protected function setUp(): void
    {
        $this->client = $this->makeClient();
    }

    /**
     * @param array{base_url?: string, timeout?: int|float, connect_timeout?: int|float, max_retries?: int, user_agent?: string} $options
     */
    protected function makeClient(array $options = []): OxiMailingClient
    {
        $this->mock = new MockHandler();
        $this->history = [];
        $stack = HandlerStack::create($this->mock);
        /** @var array<int, array{request: RequestInterface}> $history */
        $history = &$this->history;
        $stack->push(Middleware::history($history));
        $options["handler"] = $stack;
        $options["max_retries"] ??= 0;
        return new OxiMailingClient("login", "password", $options);
    }

    /**
     * Queues a JSON answer.
     *
     * @param array<string, string> $headers
     */
    protected function queueJson(mixed $data, int $status = 200, array $headers = []): void
    {
        $this->mock->append(new Response($status, array_merge(["Content-Type" => "application/json"], $headers), (string)json_encode($data)));
    }

    /**
     * Queues a raw answer.
     *
     * @param array<string, string> $headers
     */
    protected function queueRaw(string $body, int $status = 200, array $headers = []): void
    {
        $this->mock->append(new Response($status, $headers, $body));
    }

    /** Queues the usual {"Code": 200, "Message": "OK"} answer. */
    protected function queueOk(): void
    {
        $this->queueJson(["Code" => 200, "Message" => "OK"]);
    }

    protected function queueNoContent(): void
    {
        $this->mock->append(new Response(204));
    }

    protected function lastRequest(): RequestInterface
    {
        $last = end($this->history);
        self::assertNotFalse($last, "No request was sent.");
        return $last["request"];
    }

    protected function request(int $index): RequestInterface
    {
        self::assertArrayHasKey($index, $this->history);
        return $this->history[$index]["request"];
    }

    /**
     * Query parameters of a request.
     *
     * @return array<string, string>
     */
    protected static function query(RequestInterface $request): array
    {
        parse_str($request->getUri()->getQuery(), $query);
        $result = [];
        foreach ($query as $key => $value) {
            $result[(string)$key] = is_string($value) ? $value : (string)json_encode($value);
        }
        return $result;
    }

    /**
     * Form body of a request.
     *
     * @return array<string, string>
     */
    protected static function form(RequestInterface $request): array
    {
        parse_str((string)$request->getBody(), $form);
        $result = [];
        foreach ($form as $key => $value) {
            $result[(string)$key] = is_string($value) ? $value : (string)json_encode($value);
        }
        return $result;
    }

    /**
     * JSON body of a request.
     *
     * @return array<array-key, mixed>
     */
    protected static function jsonBody(RequestInterface $request): array
    {
        $json = json_decode((string)$request->getBody(), true);
        self::assertIsArray($json);
        return $json;
    }

    protected static function assertRoute(RequestInterface $request, string $method, string $path): void
    {
        self::assertSame($method, $request->getMethod());
        self::assertSame($path, $request->getUri()->getPath());
    }
}
