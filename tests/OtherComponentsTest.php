<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use DateTime;
use Oxemis\OxiMailing\Components\HistoryAPI;
use Oxemis\OxiMailing\Objects\HistorySending;

final class OtherComponentsTest extends ApiTestCase
{
    public function testCallbacks(): void
    {
        $this->queueJson(["URL" => "https://www.example.com/callback", "MinInterval" => 600, "LastOK" => "2026-11-28T10:00:00+01:00"]);
        $callback = $this->client->callbacksAPI->getCallback("trk2");
        self::assertSame(["trackingaccountid" => "trk2"], self::query($this->lastRequest()));
        self::assertNotNull($callback);
        self::assertSame("https://www.example.com/callback", $callback->getUrl());
        self::assertSame(600, $callback->getMinInterval());
        self::assertNotNull($callback->getLastOK());

        $this->queueNoContent();
        self::assertNull($this->client->callbacksAPI->getCallback());

        $this->queueOk();
        self::assertTrue($this->client->callbacksAPI->setCallback("https://www.example.com/callback", 300));
        self::assertRoute($this->lastRequest(), "POST", "/callbacks");
        self::assertSame(["url" => "https://www.example.com/callback", "mininterval" => "300"], self::form($this->lastRequest()));

        $this->queueOk();
        self::assertTrue($this->client->callbacksAPI->deleteCallback());
        self::assertRoute($this->lastRequest(), "DELETE", "/callbacks");
    }

    public function testHistory(): void
    {
        $this->queueJson([
            "query" => ["x-startdate" => "2026-11-01T00:00:00+01:00", "x-enddate" => "2026-11-08T00:00:00+01:00"],
            "data" => [
                [
                    "SendingId" => "10", "StartDate" => "2026-11-02 10:00:00", "EndDate" => "2026-11-02 10:05:00",
                    "TotalEmails" => "100", "Server" => "srv1",
                    "SendingInfos" => ["type" => "API", "subject" => "Hello", "sender" => "news@example.com", "campaign" => "Welcome", "source" => "API"],
                ],
                ["SendingId" => "11", "StartDate" => "2026-11-02 11:00:00", "EndDate" => null, "TotalEmails" => "3", "Server" => "srv2", "SendingInfos" => ["type" => "SMTP"]],
            ],
        ]);
        $sendings = $this->client->historyAPI->getSendings(HistoryAPI::TYPE_ALL, new DateTime("2026-11-01T00:00:00+01:00"), null, null, HistoryAPI::SOURCE_API);
        self::assertRoute($this->lastRequest(), "GET", "/history");
        self::assertSame(["type" => "all", "start" => "2026-11-01T00:00:00+01:00", "source" => "api"], self::query($this->lastRequest()));
        self::assertSame(10, $sendings[0]->getSendingId());
        self::assertSame(HistorySending::TYPE_API, $sendings[0]->getType());
        self::assertSame(HistorySending::SOURCE_API, $sendings[0]->getSource());
        self::assertSame("Welcome", $sendings[0]->getCampaign());
        self::assertSame(100, $sendings[0]->getTotalEmails());
        self::assertNull($sendings[1]->getSubject());
        self::assertNull($sendings[1]->getEndDate());

        $this->queueNoContent();
        self::assertSame([], $this->client->historyAPI->getSendings());
    }

    public function testLogs(): void
    {
        $this->queueJson([["SendingId" => 10, "Email" => "jane@example.com", "Date" => "2026-11-02 10:00:01", "Log" => "to=<jane@example.com>, status=sent"]]);
        $logs = $this->client->historyAPI->getLogs("jane@example.com");
        self::assertRoute($this->lastRequest(), "GET", "/history/logs");
        self::assertSame(["email" => "jane@example.com"], self::query($this->lastRequest()));
        self::assertSame(10, $logs[0]->getSendingId());
        self::assertSame("to=<jane@example.com>, status=sent", $logs[0]->getLog());
        self::assertNotNull($logs[0]->getDate());
    }

    public function testTrackingAccounts(): void
    {
        $this->queueJson([["ID" => "trk1", "Caption" => "Newsletter"]]);
        $accounts = $this->client->trackingAccountsAPI->getTrackingAccounts();
        self::assertRoute($this->lastRequest(), "GET", "/trackingaccounts");
        self::assertSame("trk1", $accounts[0]->getId());
        self::assertSame("Newsletter", $accounts[0]->getCaption());

        $this->queueOk();
        self::assertTrue($this->client->trackingAccountsAPI->renameTrackingAccount("trk1", "Brand A"));
        self::assertRoute($this->lastRequest(), "POST", "/trackingaccounts");
        self::assertSame(["trackingaccountid" => "trk1", "caption" => "Brand A"], self::form($this->lastRequest()));
    }

    public function testTools(): void
    {
        $this->queueJson(["SPF" => "v=spf1 -all", "Result" => "OK", "Errors" => [], "Notices" => ["no mx"]]);
        $spf = $this->client->toolsAPI->checkSpf("example.com");
        self::assertRoute($this->lastRequest(), "GET", "/tools/checkspf");
        self::assertTrue($spf->isValid());
        self::assertSame(["no mx"], $spf->getNotices());

        $this->queueJson([["Link" => "https://www.example.com", "IsFormatValid" => true, "IsLinkAccessible" => false, "Scheme" => "https", "Status" => 404]]);
        $links = $this->client->toolsAPI->checkLinks('<a href="https://www.example.com">x</a>');
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/tools/checklinks");
        self::assertSame(["html" => '<a href="https://www.example.com">x</a>'], self::form($request));
        self::assertFalse($links[0]->isLinkAccessible());
        self::assertSame(404, $links[0]->getStatus());

        $this->queueNoContent();
        self::assertSame([], $this->client->toolsAPI->checkLinks("<p>no link</p>"));
    }
}
