<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Oxemis\OxiMailing\Configuration;
use Oxemis\OxiMailing\Http\Transport;
use Oxemis\OxiMailing\OxiMailingException;

final class ClientTest extends ApiTestCase
{
    public function testStandardBasicAuthenticationAndUserAgent(): void
    {
        $this->queueJson(["CompanyName" => "Example"]);
        $this->client->userAPI->getUser();

        $request = $this->lastRequest();
        self::assertSame("Basic " . base64_encode("login:password"), $request->getHeaderLine("Authorization"));
        self::assertStringStartsWith("oximailing-php/" . Configuration::WRAPPER_VERSION, $request->getHeaderLine("User-Agent"));
        self::assertSame("https://api.oximailing.com/user", (string)$request->getUri());
        // Historical accessors
        self::assertSame(base64_encode("login:password"), $this->client->getAuth());
        self::assertSame("https://api.oximailing.com", $this->client->getBaseURL());
        self::assertSame($request->getHeaderLine("User-Agent"), $this->client->getUserAgent());
    }

    public function testWrapperVersionIsUpToDate(): void
    {
        $changelog = (string)file_get_contents(__DIR__ . "/../CHANGELOG.md");
        self::assertStringContainsString("## [" . Configuration::WRAPPER_VERSION . "]", $changelog);
    }

    public function testOptions(): void
    {
        $client = $this->makeClient(["base_url" => "https://api.example.com/", "user_agent" => "MyApp/2.0"]);
        $this->queueJson(["CompanyName" => "Example"]);
        $client->userAPI->getUser();
        $request = $this->lastRequest();
        self::assertSame("https://api.example.com/user", (string)$request->getUri());
        self::assertStringEndsWith(" MyApp/2.0", $request->getHeaderLine("User-Agent"));
    }

    public function testUnknownOptionIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Transport(base64_encode("login:password"), ["timout" => 3]);
    }

    public function testComponentsShareOneTransport(): void
    {
        $this->queueJson(["CompanyName" => "Example"]);
        $this->queueJson(["OK" => [], "PENDING" => []]);
        $this->client->userAPI->getUser();
        $this->client->sendersAPI->getSenders();
        // Both requests went through the same handler (one HTTP client)
        self::assertCount(2, $this->history);
    }

    public function testRetriesOnTooManyRequests(): void
    {
        $client = $this->makeClient(["max_retries" => 2]);
        $this->queueJson(["Code" => 429, "Message" => "Too many requests"], 429, ["Retry-After" => "0"]);
        $this->queueJson(["Code" => 429, "Message" => "Too many requests"], 429, ["Retry-After" => "0"]);
        $this->queueJson(["CompanyName" => "Example"]);

        self::assertSame("Example", $client->userAPI->getUser()->getCompanyName());
        self::assertCount(3, $this->history);
    }

    public function testTooManyRequestsAfterRetries(): void
    {
        $client = $this->makeClient(["max_retries" => 1]);
        $this->queueJson(["Code" => 429, "Message" => "Too many requests"], 429, ["Retry-After" => "0"]);
        $this->queueJson(["Code" => 429, "Message" => "Too many requests"], 429, ["Retry-After" => "0"]);

        try {
            $client->userAPI->getUser();
            self::fail("An exception was expected.");
        } catch (OxiMailingException $e) {
            self::assertSame(429, $e->getCode());
            self::assertSame(429, $e->getHttpStatus());
        }
        self::assertCount(2, $this->history);
    }

    public function testNetworkErrorBecomesOxiMailingException(): void
    {
        $this->mock->append(new ConnectException("Could not resolve host", new Request("GET", "/user")));
        try {
            $this->client->userAPI->getUser();
            self::fail("An exception was expected.");
        } catch (OxiMailingException $e) {
            self::assertSame(0, $e->getCode());
            self::assertNull($e->getHttpStatus());
            self::assertInstanceOf(ConnectException::class, $e->getPrevious());
            self::assertTrue($e->isNetworkError());
        }
    }

    public function testApiErrorKeepsReasonAndDetails(): void
    {
        $this->queueJson([
            "Code" => 400,
            "Message" => "Unknown merge fields: {{Name}}.",
            "Reason" => "UNKNOWN_MERGE_FIELDS",
            "Details" => [["Field" => "Name", "MissingFor" => 2]],
        ], 400);
        try {
            $this->client->userAPI->getUser();
            self::fail("An exception was expected.");
        } catch (OxiMailingException $e) {
            self::assertSame(400, $e->getCode());
            self::assertSame("Unknown merge fields: {{Name}}.", $e->getMessage());
            self::assertSame(OxiMailingException::REASON_UNKNOWN_MERGE_FIELDS, $e->getReason());
            self::assertSame([["Field" => "Name", "MissingFor" => 2]], $e->getDetails());
            self::assertNotNull($e->getResponseBody());
        }
    }

    public function testErrorWithoutJsonBody(): void
    {
        $this->mock->append(new Response(502, [], "<html>Bad gateway</html>"));
        try {
            $this->client->userAPI->getUser();
            self::fail("An exception was expected.");
        } catch (OxiMailingException $e) {
            self::assertSame(502, $e->getCode());
            self::assertSame("Bad Gateway", $e->getMessage());
        }
    }

    public function testInvalidJsonAnswer(): void
    {
        $this->queueRaw("not json");
        $this->expectException(OxiMailingException::class);
        $this->expectExceptionCode(666);
        $this->client->userAPI->getUser();
    }

    public function testEmptyJsonArrayIsAnAnswerNotAnError(): void
    {
        $this->queueJson([]);
        self::assertSame([], $this->client->listsAPI->getLists());
    }
}
