<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use Oxemis\OxiMailing\Objects\BouncedEmail;
use Oxemis\OxiMailing\Objects\UnsubscribedEmail;

final class ExclusionListsTest extends ApiTestCase
{
    public function testLegacyUnsubscribeListKeepsItsFormat(): void
    {
        $this->queueJson([
            "query" => ["x-oximailing-cs" => "7", "x-oximailing-lastid" => "12"],
            "data" => [["Id" => 12, "Email" => "jane@example.com"], ["Id" => 10, "Email" => "joe@example.com"]],
        ]);
        $list = $this->client->blacklistsAPI->getBlacklistedEmails();
        self::assertSame([12 => "jane@example.com", 10 => "joe@example.com"], $list);
        self::assertRoute($this->lastRequest(), "GET", "/blacklists");
        self::assertSame([], self::query($this->lastRequest()));

        $this->queueJson(["query" => [], "data" => [["Id" => 13, "Email" => "new@example.com"]]]);
        $this->client->blacklistsAPI->getBlacklistedEmails(12, "trk2");
        self::assertSame(["lastid" => "12", "trackingaccountid" => "trk2"], self::query($this->lastRequest()));

        $this->queueNoContent();
        self::assertNull($this->client->blacklistsAPI->getBlacklistedEmails());
    }

    public function testAddAndRemoveUseTheEmailsParameterInTheBody(): void
    {
        // Before 1.2.0, "email" was sent instead of "emails": the API always answered 400.
        $this->queueOk();
        self::assertTrue($this->client->blacklistsAPI->addEmailToBlacklist("jane@example.com", "trk2"));
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/blacklists");
        self::assertSame(["Emails" => ["jane@example.com"]], self::jsonBody($request));
        self::assertSame("application/json", $request->getHeaderLine("Content-Type"));
        self::assertSame(["trackingaccountid" => "trk2"], self::query($request));

        $this->queueOk();
        self::assertTrue($this->client->blacklistsAPI->deleteEmailInBlacklist("jane@example.com"));
        $request = $this->lastRequest();
        self::assertRoute($request, "DELETE", "/blacklists");
        self::assertSame(["Emails" => ["jane@example.com"]], self::jsonBody($request));
        self::assertSame("", $request->getUri()->getQuery());

        $this->queueOk();
        $this->client->blacklistsAPI->addEmails("a@example.com; b@example.com");
        self::assertSame(["Emails" => ["a@example.com", "b@example.com"]], self::jsonBody($this->lastRequest()));
    }

    public function testUnsubscribeListPageWithDetails(): void
    {
        $this->queueJson([
            "query" => ["x-oximailing-cs" => "7", "x-oximailing-lastid" => "99", "x-oximailing-details" => "1"],
            "data" => [
                ["Id" => 1, "Email" => "jane@example.com", "DateAdded" => "2026-11-01T10:00:00+01:00", "Source" => "link"],
                ["Id" => 2, "Email" => "joe@example.com", "DateAdded" => null, "Source" => null],
            ],
        ]);
        $page = $this->client->blacklistsAPI->getEntries(-1, 2, true);
        self::assertSame(["limit" => "2", "details" => "1"], self::query($this->lastRequest()));
        self::assertSame("7", $page->getSyncVersion());
        self::assertSame(99, $page->getLastId());
        self::assertSame(2, $page->getMaxId());
        self::assertTrue($page->isDetailsComplete());
        self::assertSame(["jane@example.com", "joe@example.com"], $page->getEmails());
        $first = $page->getEntries()[0];
        self::assertSame(UnsubscribedEmail::SOURCE_LINK, $first->getSource());
        self::assertSame("2026-11-01", $first->getDateAdded()?->format("Y-m-d"));
        self::assertNull($page->getEntries()[1]->getSource());
    }

    public function testIterateEntriesFollowsTheCursor(): void
    {
        $this->queueJson(["query" => [], "data" => [["Id" => 1, "Email" => "a@example.com"], ["Id" => 2, "Email" => "b@example.com"]]]);
        $this->queueJson(["query" => [], "data" => [["Id" => 3, "Email" => "c@example.com"]]]);
        $emails = [];
        foreach ($this->client->blacklistsAPI->iterateEntries(-1, 2) as $entry) {
            $emails[] = $entry->getEmail();
        }
        self::assertSame(["a@example.com", "b@example.com", "c@example.com"], $emails);
        self::assertSame(["limit" => "2"], self::query($this->request(0)));
        self::assertSame(["lastid" => "2", "limit" => "2"], self::query($this->request(1)));
    }

    public function testSyncInfo(): void
    {
        $this->queueJson(["Accounts" => [
            ["Id" => "trk1", "Caption" => "Newsletter", "Cs" => "4", "LastId" => 120],
            ["Id" => "trk2", "Caption" => "Old", "Cs" => null, "LastId" => 0, "Error" => "Tracking server unavailable"],
        ]]);
        $infos = $this->client->blacklistsAPI->getSyncInfo(true);
        self::assertSame(["info" => "1", "force" => "1"], self::query($this->lastRequest()));
        self::assertSame("4", $infos[0]->getSyncVersion());
        self::assertSame(120, $infos[0]->getLastId());
        self::assertFalse($infos[0]->hasError());
        self::assertNull($infos[1]->getSyncVersion());
        self::assertTrue($infos[1]->hasError());
    }

    public function testBounceList(): void
    {
        $this->queueJson(["query" => ["x-oximailing-cs" => "2"], "data" => [["Id" => 5, "Email" => "old@example.com"]]]);
        self::assertSame([5 => "old@example.com"], $this->client->bouncesAPI->getBouncedEmails());
        self::assertRoute($this->lastRequest(), "GET", "/bounces");

        $this->queueJson([
            "query" => ["x-oximailing-cs" => "2", "x-oximailing-lastid" => "5", "x-oximailing-details" => "0"],
            "data" => [["Id" => 5, "Email" => "old@example.com", "DateAdded" => "2026-10-01 12:00:00", "Type" => "hard", "Reason" => "user unknown"]],
        ]);
        $page = $this->client->bouncesAPI->getEntries(-1, 100, true, true);
        self::assertSame(["limit" => "100", "details" => "1", "force" => "1"], self::query($this->lastRequest()));
        self::assertFalse($page->isDetailsComplete());
        $entry = $page->getEntries()[0];
        self::assertSame(BouncedEmail::TYPE_HARD, $entry->getType());
        self::assertSame("user unknown", $entry->getReason());
        self::assertSame("Europe/Paris", $entry->getDateAdded()?->getTimezone()->getName());

        $this->queueOk();
        self::assertTrue($this->client->bouncesAPI->addEmailToBouncelist("old@example.com"));
        self::assertSame(["Emails" => ["old@example.com"]], self::jsonBody($this->lastRequest()));
        $this->queueOk();
        self::assertTrue($this->client->bouncesAPI->deleteEmailInBouncelist("old@example.com"));
        self::assertRoute($this->lastRequest(), "DELETE", "/bounces");
        self::assertSame(["Emails" => ["old@example.com"]], self::jsonBody($this->lastRequest()));

        $this->queueNoContent();
        self::assertNull($this->client->bouncesAPI->getBouncedEmails());
    }

    public function testComplaintsTolerateNullDates(): void
    {
        $this->queueJson([[
            "SendingId" => 42,
            "Email" => "jane@example.com",
            "FromName" => "Example",
            "FromMail" => "news@example.com",
            "Subject" => "Hello",
            "MessageDate" => null,
            "ComplaintDate" => "2026-11-02T08:00:00+01:00",
            "ComplaintOperator" => "Orange",
        ]]);
        $complaints = $this->client->complaintsAPI->getComplaints();
        self::assertNotNull($complaints);
        self::assertSame(42, $complaints[0]->getSendingId());
        self::assertNull($complaints[0]->getMessageDate());
        self::assertSame("Orange", $complaints[0]->getComplaintOperator());

        $this->queueNoContent();
        self::assertNull($this->client->complaintsAPI->getComplaints());
    }
}
