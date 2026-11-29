<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use DateTime;
use InvalidArgumentException;
use Oxemis\OxiMailing\Components\TrackingAPI;
use Oxemis\OxiMailing\Objects\Event;

final class TrackingTest extends ApiTestCase
{
    public function testGetEventsWithSeveralTypes(): void
    {
        $this->queueJson([
            "query" => ["x-startdate" => "2026-11-01T00:00:00+01:00", "x-enddate" => "2026-11-08T00:00:00+01:00"],
            "data" => [[
                "SendingId" => "42",
                "EventDate" => "2026-11-02 10:00:00",
                "EventEmail" => "jane@example.com",
                "EventType" => "click",
                "EventInfos" => ["URL" => "https://www.example.com", "EmailingName" => "Welcome"],
            ]],
        ]);
        $events = $this->client->trackingAPI->getEvents(
            [Event::EVENT_TYPE_OPEN, Event::EVENT_TYPE_CLICK],
            "jane@example.com",
            new DateTime("2026-11-01T00:00:00+01:00"),
            new DateTime("2026-11-08T00:00:00+01:00"),
            42,
            "trk2"
        );
        self::assertSame([
            "type" => "open,click",
            "email" => "jane@example.com",
            "start" => "2026-11-01T00:00:00+01:00",
            "end" => "2026-11-08T00:00:00+01:00",
            "sendingid" => "42",
            "trackingaccountid" => "trk2",
        ], self::query($this->lastRequest()));
        self::assertNotNull($events);
        self::assertSame(42, $events[0]->getSendingId());
        self::assertSame("https://www.example.com", $events[0]->getEventInfo()["URL"]);
        self::assertSame("2026-11-02 10:00:00", $events[0]->getEventDate()?->format("Y-m-d H:i:s"));

        $this->queueNoContent();
        self::assertNull($this->client->trackingAPI->getEvents(TrackingAPI::EVENT_TYPE_ALL));
        self::assertSame(["type" => "all"], self::query($this->lastRequest()));
    }

    public function testReports(): void
    {
        $this->queueJson([["SendingId" => "1,2", "ReportUrl" => "https://report.example.com/?1"], ["SendingId" => "3", "ReportUrl" => "https://report.example.com/?3"]]);
        $reports = $this->client->trackingAPI->getReports([1, 2, 3], "fr");
        self::assertSame(["sendingid" => "1,2,3", "lng" => "fr"], self::query($this->lastRequest()));
        self::assertSame([1, 2], $reports[0]->getSendingIds());
        self::assertSame("https://report.example.com/?3", $reports[1]->getUrl());

        $this->queueJson([["SendingId" => "1", "ReportUrl" => "https://report.example.com/?1"]]);
        self::assertSame("https://report.example.com/?1", $this->client->trackingAPI->getReportURL(1));
    }

    public function testStatistics(): void
    {
        $this->queueJson(["NbSent" => 100, "NbOpeners" => 40, "NbClicks" => 12, "SendingIds" => "1,2", "SendingIdsNotFound" => "3"]);
        $stats = $this->client->trackingAPI->getStatistics([1, 2, 3]);
        self::assertSame(["sendingid" => "1,2,3"], self::query($this->lastRequest()));
        self::assertNotNull($stats);
        self::assertSame(100, $stats->getNbSent());
        self::assertSame(40, $stats->getNbOpeners());
        self::assertSame([1, 2], $stats->getSendingIds());
        self::assertSame([3], $stats->getSendingIdsNotFound());

        $this->queueJson(["NbSent" => 5, "x-startdate" => "2026-11-01T00:00:00+01:00", "x-enddate" => "2026-11-30T00:00:00+01:00"]);
        $stats = $this->client->trackingAPI->getStatistics(null, new DateTime("2026-11-01T00:00:00+01:00"));
        self::assertSame(["start" => "2026-11-01T00:00:00+01:00"], self::query($this->lastRequest()));
        self::assertSame("2026-11-30", $stats?->getEndDate()?->format("Y-m-d"));

        $this->queueNoContent();
        self::assertNull($this->client->trackingAPI->getStatistics(1));
    }

    public function testStatisticsBySending(): void
    {
        $this->queueJson([
            "query" => new \stdClass(),
            "data" => [["SendingId" => 1, "CampaignId" => "c1", "CampaignName" => "Welcome", "NbSent" => 10, "NbRecipients" => 10, "NbConsenting" => null]],
            "SendingIdsNotFound" => "",
        ]);
        $result = $this->client->trackingAPI->getStatisticsBySending("1");
        self::assertSame(["sendingid" => "1", "bysending" => "1"], self::query($this->lastRequest()));
        self::assertNotNull($result);
        $sending = $result->getSendings()[0];
        self::assertSame("Welcome", $sending->getCampaignName());
        self::assertSame(10, $sending->getNbRecipients());
        self::assertNull($sending->getNbConsenting());
        self::assertSame([], $result->getSendingIdsNotFound());
        self::assertNull($result->getStartDate());
    }

    public function testStatisticsNeedIdsOrDates(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->client->trackingAPI->getStatistics([1], new DateTime());
    }

    public function testLegacyStatistics(): void
    {
        $this->queueJson(["NbSent" => 3]);
        $stats = $this->client->trackingAPI->getStatisticsForSendingId(1);
        self::assertNotNull($stats);
        self::assertSame(3, $stats->NbSent ?? null);

        // Before 1.2.0, a 204 gave a TypeError
        $this->queueNoContent();
        self::assertNull($this->client->trackingAPI->getStatisticsForSendingId(1));
    }
}
