<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use Oxemis\OxiMailing\Objects\User;

final class UserAndSendersTest extends ApiTestCase
{
    public function testGetUserReadsEveryField(): void
    {
        $this->queueJson([
            "CompanyName" => "Example Inc.",
            "Credits" => "1500",
            "AICredits" => 20,
            "CreditsValidBefore" => "2026-12-31",
            "DailyLimit" => 20000,
            "Subscription" => 100000,
            "SubscriptionValidFrom" => "2026-12-01",
            "SubscriptionValidBefore" => "2027-11-30",
            "SubscriptionUsedThisMonth" => 1234,
            "SubscriptionRenewDay" => 15,
            "Features" => ["RecipientAttachments"],
            "DedicatedIp" => "192.0.2.10",
            "DedicatedDomain" => null,
            "PremiumValidBefore" => "2027-01-31",
            "TrackingAccounts" => [["ID" => "trk1", "Caption" => "Newsletter"], ["ID" => "trk2", "Caption" => ""]],
            "SMTPAccess" => ["Active" => true, "Server" => "smtp.example.com"],
            "ScheduledMaintenance" => ["Start" => "2026-12-05T22:00:00+01:00", "End" => "2026-12-05T23:00:00+01:00"],
            "SomethingNew" => "ignored",
        ]);

        $user = $this->client->userAPI->getUser();
        self::assertRoute($this->lastRequest(), "GET", "/user");

        self::assertSame("Example Inc.", $user->getCompanyName());
        self::assertSame(1500, $user->getCredits());
        self::assertSame(20, $user->getAICredits());
        self::assertSame(20000, $user->getDailyLimit());
        self::assertSame(100000, $user->getSubscription());
        self::assertSame(1234, $user->getSubscriptionUsedThisMonth());
        self::assertSame(15, $user->getSubscriptionRenewDay());
        self::assertSame("192.0.2.10", $user->getDedicatedIp());
        self::assertNull($user->getDedicatedDomain());
        self::assertTrue($user->hasFeature(User::FEATURE_RECIPIENT_ATTACHMENTS));
        self::assertSame(["RecipientAttachments"], $user->getFeatures());
        self::assertTrue($user->getSmtpAccessActive());
        self::assertSame("smtp.example.com", $user->getSmtpAccessServer());
        self::assertSame([["ID" => "trk1", "Caption" => "Newsletter"], ["ID" => "trk2", "Caption" => ""]], $user->getTrackingAccounts());
        self::assertSame("trk1", $user->getTrackingAccountList()[0]->getId());
        self::assertSame("ignored", $user->getRawData()["SomethingNew"]);

        // Calendar days: 00:00, Paris time
        $day = $user->getCreditsValidBefore();
        self::assertNotNull($day);
        self::assertSame("2026-12-31 00:00:00 Europe/Paris", $day->format("Y-m-d H:i:s e"));
        self::assertSame("2026-12-01", $user->getSubscriptionValidFrom()?->format("Y-m-d"));
        self::assertSame("2027-11-30", $user->getSubscriptionValidBefore()?->format("Y-m-d"));
        self::assertSame("2027-01-31", $user->getPremiumValidBefore()?->format("Y-m-d"));
        self::assertSame("2026-12-05T22:00:00+01:00", $user->getScheduledMaintenanceStart()?->format(DATE_RFC3339));
        self::assertNotNull($user->getScheduledMaintenanceEnd());
    }

    public function testDeprecatedSubscriptionGettersNowWork(): void
    {
        $this->queueJson(["CompanyName" => "Example", "Subscription" => 5000, "SubscriptionUsedThisMonth" => 12]);
        $user = $this->client->userAPI->getUser();
        // Before 1.2.0, these misspelled getters always returned 0
        self::assertSame(5000, $user->getSubcription());
        self::assertSame(12, $user->getSubcriptionUsedThisMonth());
    }

    public function testNullAndMissingFieldsDoNotFail(): void
    {
        $this->queueJson([
            "companyname" => "lower case keys",
            "Credits" => null,
            "CreditsValidBefore" => null,
            "DedicatedIp" => null,
            "SubscriptionRenewDay" => null,
            "TrackingAccounts" => [],
            "SMTPAccess" => ["Active" => false],
        ]);
        $user = $this->client->userAPI->getUser();
        self::assertSame("lower case keys", $user->getCompanyName());
        self::assertSame(0, $user->getCredits());
        self::assertNull($user->getCreditsValidBefore());
        self::assertNull($user->getDedicatedIp());
        self::assertNull($user->getSubscriptionRenewDay());
        self::assertSame(0, $user->getSubscription());
        self::assertNull($user->getDailyLimit());
        self::assertSame([], $user->getFeatures());
        self::assertFalse($user->hasFeature(User::FEATURE_RECIPIENT_ATTACHMENTS));
        self::assertFalse($user->getSmtpAccessActive());
        self::assertNull($user->getSmtpAccessServer());
        self::assertNull($user->getScheduledMaintenanceStart());
    }

    public function testSendersInOneCall(): void
    {
        $this->queueJson(["OK" => ["sender@example.com"], "PENDING" => ["new@example.com"]]);
        $senders = $this->client->sendersAPI->getSenders();
        self::assertSame(["sender@example.com"], $senders->getValidated());
        self::assertSame(["new@example.com"], $senders->getPending());

        $this->queueJson(["OK" => ["sender@example.com"], "PENDING" => []]);
        self::assertSame(["sender@example.com"], $this->client->sendersAPI->getValidatedSenders());
        $this->queueJson(["OK" => [], "PENDING" => ["new@example.com"]]);
        self::assertSame(["new@example.com"], $this->client->sendersAPI->getPendingSenders());
    }

    public function testSendersOnNoContent(): void
    {
        $this->queueNoContent();
        self::assertSame([], $this->client->sendersAPI->getValidatedSenders());
        $this->queueNoContent();
        self::assertSame([], $this->client->sendersAPI->getPendingSenders());
    }

    public function testAddAndDeleteSender(): void
    {
        $this->queueOk();
        self::assertTrue($this->client->sendersAPI->addSender("new@example.com", "fr"));
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/senders");
        self::assertSame(["email" => "new@example.com", "lng" => "fr"], self::form($request));
        self::assertSame("", $request->getUri()->getQuery(), "The address must not be in the URL.");

        $this->queueOk();
        self::assertTrue($this->client->sendersAPI->deleteSender("new@example.com"));
        self::assertRoute($this->lastRequest(), "DELETE", "/senders");
        self::assertSame(["email" => "new@example.com"], self::query($this->lastRequest()));
    }
}
