<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use Oxemis\OxiMailing\Objects\Domain;

final class DomainsTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function domain(string $name): array
    {
        return [
            "Domain" => $name,
            "Documentation" => "https://auth.example.com/guide",
            "SPF_valid" => true,
            "DKIM_valid" => false,
            "TRCK_valid" => true,
            "DMARC_valid" => true,
            "Auth_detail" => ["TRCK" => ["TRCK_dns_redirectto" => "trk.example.net", "TRCK_https" => true]],
        ];
    }

    public function testGetDomainsWithLanguageAndAuthDetail(): void
    {
        $this->queueJson([self::domain("example.com"), self::domain("example.org")]);
        $domains = $this->client->domainsAPI->getDomains("fr");
        self::assertNotNull($domains);
        self::assertCount(2, $domains);
        self::assertSame(["lng" => "fr"], self::query($this->lastRequest()));

        $domain = $domains[0];
        self::assertSame("example.com", $domain->getDomain());
        self::assertTrue($domain->isSpfValid());
        self::assertFalse($domain->isDkimValid());
        self::assertTrue($domain->isTrckValid());
        self::assertTrue($domain->isDmarcValid());
        $detail = $domain->getAuthDetail();
        self::assertIsArray($detail);
        self::assertIsArray($detail["TRCK"]);
        self::assertSame("trk.example.net", $detail["TRCK"]["TRCK_dns_redirectto"]);

        $this->queueNoContent();
        self::assertNull($this->client->domainsAPI->getDomains());
    }

    public function testGetDomain(): void
    {
        $this->queueJson(self::domain("example.com"));
        $domain = $this->client->domainsAPI->getDomain("example.com");
        self::assertInstanceOf(Domain::class, $domain);
        self::assertSame(["domain" => "example.com"], self::query($this->lastRequest()));

        $this->queueNoContent();
        self::assertNull($this->client->domainsAPI->getDomain("unknown.example"));
    }

    public function testAddDeleteRefresh(): void
    {
        $this->queueOk();
        self::assertTrue($this->client->domainsAPI->addDomain("example.com"));
        self::assertRoute($this->lastRequest(), "POST", "/domains");
        $this->queueOk();
        self::assertTrue($this->client->domainsAPI->deleteDomain("example.com"));
        self::assertRoute($this->lastRequest(), "DELETE", "/domains");
        $this->queueOk();
        self::assertTrue($this->client->domainsAPI->refreshDomain("example.com"));
        self::assertRoute($this->lastRequest(), "GET", "/domains/refresh");
        self::assertSame(["domain" => "example.com"], self::query($this->lastRequest()));
    }

    public function testTrackingByDns(): void
    {
        $this->queueOk();
        self::assertTrue($this->client->domainsAPI->setTrackingByDns("example.com", "stats"));
        $request = $this->lastRequest();
        self::assertRoute($request, "PUT", "/domains/tracking");
        self::assertSame("application/json", $request->getHeaderLine("Content-Type"));
        self::assertSame(["domain" => "example.com"], self::query($request));
        self::assertSame(["method" => "dns", "subdomain" => "stats"], self::jsonBody($request));
    }

    public function testTrackingByFiles(): void
    {
        $this->queueOk();
        $this->client->domainsAPI->setTrackingByFiles("example.com", "/o.php", "/c.php", "/d.php", true, "www", "fr");
        $request = $this->lastRequest();
        self::assertSame(["domain" => "example.com", "lng" => "fr"], self::query($request));
        self::assertSame([
            "method" => "files",
            "https" => true,
            "path_open" => "/o.php",
            "path_click" => "/c.php",
            "path_unsub" => "/d.php",
            "subdomain" => "www",
        ], self::jsonBody($request));
    }

    public function testCheckSpfFlattensTheGroups(): void
    {
        $this->queueJson([
            "OK" => ["example.com" => ["SPF_Value" => "v=spf1 include:_spf.example.net ~all", "Result" => "OK", "Detail" => "SPF Valid"]],
            "KO" => ["example.org" => ["SPF_Value" => "", "Result" => "KO", "Detail" => "SPF is invalid", "Errors" => ["[fatal] no record"]]],
        ]);
        $checks = $this->client->domainsAPI->checkSpf();
        self::assertRoute($this->lastRequest(), "GET", "/domains/checkspf");
        self::assertCount(2, $checks);
        self::assertSame("example.com", $checks[0]->getDomain());
        self::assertTrue($checks[0]->isValid());
        self::assertSame("example.org", $checks[1]->getDomain());
        self::assertFalse($checks[1]->isValid());
        self::assertSame(["[fatal] no record"], $checks[1]->getErrors());
    }

    public function testReservedDomainsLoadTheirClass(): void
    {
        // Before 1.2.0, a wrong case in the namespace made this class impossible to autoload.
        $this->queueJson([[
            "Domain" => "example-mail.com",
            "EmailRedirection" => "contact@example.com",
            "WebRedirection" => "https://www.example.com",
            "CreatedAt" => "2026-01-10T00:00:00+01:00",
            "ExpirationDate" => "2027-01-10T00:00:00+01:00",
            "Ready" => true,
        ]]);
        $domains = $this->client->domainsAPI->getReservedDomains();
        self::assertNotNull($domains);
        self::assertSame("example-mail.com", $domains[0]->getDomain());
        self::assertTrue($domains[0]->isReady());
        self::assertSame("2027-01-10", $domains[0]->getExpirationDate()?->format("Y-m-d"));

        $this->queueNoContent();
        self::assertNull($this->client->domainsAPI->getReservedDomains());
    }
}
