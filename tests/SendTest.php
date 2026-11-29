<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use DateTime;
use DateTimeZone;
use Oxemis\OxiMailing\Objects\Attachment;
use Oxemis\OxiMailing\Objects\CapacityCheck;
use Oxemis\OxiMailing\Objects\InlineAttachment;
use Oxemis\OxiMailing\Objects\Message;
use Oxemis\OxiMailing\Objects\Recipient;
use Oxemis\OxiMailing\OxiMailingException;

final class SendTest extends ApiTestCase
{
    private static function message(): Message
    {
        return (new Message())
            ->setSender("news@example.com")
            ->setSubject("Hello {{Name}}")
            ->setHtmlMessage("<p>Hi {{Name}}</p>");
    }

    /**
     * @return array<string, mixed>
     */
    private static function okAnswer(): array
    {
        return [
            "SendingId" => 123456,
            "Blocked" => ["Filtered" => [["Email" => "blocked@example.com", "Token" => "t2"]], "Invalid" => []],
            "OK" => [["Email" => "jane@example.com", "Token" => "t1"]],
        ];
    }

    public function testSendSerializesTheMessage(): void
    {
        $this->queueJson(self::okAnswer());
        $message = self::message()
            ->setSenderName("Example")
            ->addRecipientEmail("jane@example.com", "Jane")
            ->setCampaignName("Welcome")
            ->setTrackEmails(true)
            ->setTrackingLogin("trk2")
            ->addCc("cc@example.com")
            ->addBcc("bcc1@example.com")->addBcc("bcc2@example.com")
            ->addReplyTo("reply@example.com")
            ->addCustomHeader("X-Ref", "42")
            ->setScheduledDateTime(new DateTime("2026-12-01 10:00:00", new DateTimeZone("Europe/Paris")));

        $sending = $this->client->sendAPI->send($message);

        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/send");
        self::assertSame("application/json", $request->getHeaderLine("Content-Type"));
        $body = self::jsonBody($request);
        self::assertSame([
            "TrackingAccountId" => "trk2",
            "CampaignName" => "Welcome",
            "TrackEmails" => true,
            "AllowDuplicates" => false,
            "ScheduledDateTime" => "2026-12-01T10:00:00+01:00",
            "CC" => "cc@example.com",
            "BCC" => "bcc1@example.com;bcc2@example.com",
        ], $body["Options"]);
        self::assertSame([
            "From" => "news@example.com",
            "Format" => "html",
            "HTML" => "<p>Hi {{Name}}</p>",
            "Text" => "",
            "Subject" => "Hello {{Name}}",
            "FromName" => "Example",
            "ReplyTo" => "reply@example.com",
            "Headers" => [["Name" => "X-Ref", "Value" => "42"]],
        ], $body["Message"]);
        self::assertSame([["Email" => "jane@example.com", "Name" => "Jane"]], $body["Recipients"]);

        self::assertSame(123456, $sending->getSendingId());
        self::assertTrue($sending->hasSendingId());
        self::assertSame(["jane@example.com"], $sending->getOKEmails());
        self::assertSame("t1", $sending->getOK()[0]->Token);
        self::assertSame(["blocked@example.com"], $sending->getFilteredEmails());
        self::assertSame([], $sending->getInvalid());
    }

    public function testRecipientFieldsDoNotLeakToTheNextRecipient(): void
    {
        $first = new Recipient();
        $first->setEmail("jane@example.com");
        $first->setName("Jane");
        $first->setMetaData(["Name" => "Jane"]);
        $first->setToken("ID1");
        $second = new Recipient();
        $second->setEmail("joe@example.com");

        $this->queueJson(self::okAnswer());
        $this->client->sendAPI->send(self::message()->addRecipient($first)->addRecipient($second));

        $recipients = self::jsonBody($this->lastRequest())["Recipients"];
        self::assertIsArray($recipients);
        self::assertSame(["Email" => "jane@example.com", "Name" => "Jane", "MetaData" => ["Name" => "Jane"], "Token" => "ID1"], $recipients[0]);
        self::assertSame(["Email" => "joe@example.com"], $recipients[1]);
    }

    public function testSenderNameIsOptional(): void
    {
        $this->queueJson(self::okAnswer());
        $this->client->sendAPI->send(self::message()->addRecipientEmail("jane@example.com"));
        $body = self::jsonBody($this->lastRequest());
        self::assertIsArray($body["Message"]);
        self::assertArrayNotHasKey("FromName", $body["Message"]);
    }

    public function testNewOptions(): void
    {
        $this->queueJson(self::okAnswer());
        $message = self::message()
            ->addRecipientEmail("jane@example.com")
            ->setUseBlacklist(false)
            ->setNewSending(true)
            ->setTrackingConsentCustomLink("https://www.example.com/consent?email={{email}}");
        $this->client->sendAPI->send($message);
        $options = self::jsonBody($this->lastRequest())["Options"];
        self::assertIsArray($options);
        self::assertFalse($options["UseBlacklist"]);
        self::assertTrue($options["NewSending"]);
        self::assertSame("https://www.example.com/consent?email={{email}}", $options["TrackingConsentCustomLink"]);
    }

    public function testSendToAList(): void
    {
        $this->queueJson(self::okAnswer());
        $this->client->sendAPI->send(self::message()->setList(45, "{{FirstName}} {{LastName}}"));
        $body = self::jsonBody($this->lastRequest());
        self::assertSame(["ListId" => 45, "Name" => "{{FirstName}} {{LastName}}"], $body["List"]);
        self::assertArrayNotHasKey("Recipients", $body);
    }

    public function testListAndRecipientsAreExclusive(): void
    {
        $this->expectException(OxiMailingException::class);
        $this->client->sendAPI->send(self::message()->setList(45)->addRecipientEmail("jane@example.com"));
    }

    public function testTrackingConsentAndRecipientAttachments(): void
    {
        $recipient = new Recipient();
        $recipient->setEmail("jane@example.com");
        $recipient->setMetaData(["Name" => "Jane"]);
        $recipient->setTrackingConsent(false);
        $recipient->setAttachments([Attachment::fromContent("%PDF-1.4", "invoice.pdf", "application/pdf")]);

        $this->queueJson(self::okAnswer());
        $message = self::message()
            ->addRecipient($recipient)
            ->setAttachments([Attachment::fromContent("hello", "readme.txt", "text/plain")])
            ->setInlineAttachments([InlineAttachment::fromContent("PNG", "logo.png", "image/png", "logo")]);
        $this->client->sendAPI->send($message);

        $body = self::jsonBody($this->lastRequest());
        self::assertIsArray($body["Recipients"]);
        self::assertSame([
            "Email" => "jane@example.com",
            "MetaData" => ["Name" => "Jane", "trackingConsent" => false],
            "Attachments" => [["ContentType" => "application/pdf", "FileName" => "invoice.pdf", "B64Content" => base64_encode("%PDF-1.4")]],
        ], $body["Recipients"][0]);
        self::assertIsArray($body["Message"]);
        self::assertSame([["ContentType" => "text/plain", "FileName" => "readme.txt", "B64Content" => base64_encode("hello")]], $body["Message"]["Attachments"]);
        self::assertSame([["ContentType" => "image/png", "FileName" => "logo.png", "B64Content" => base64_encode("PNG"), "CID" => "logo"]], $body["Message"]["InlineAttachments"]);
    }

    public function testAttachmentsFromFilesAndDeprecatedAlias(): void
    {
        $file = tempnam(sys_get_temp_dir(), "oxm");
        self::assertIsString($file);
        file_put_contents($file, "file content");
        try {
            $message = self::message()->addRecipientEmail("jane@example.com");
            $message->addAtachement($file, "doc.txt", "text/plain");
            $message->addAttachment($file, "doc2.txt", "text/plain");
            $message->addInlineAttachment($file, "img1", "img.txt", "text/plain");
            $this->queueJson(self::okAnswer());
            $this->client->sendAPI->send($message);
            $body = self::jsonBody($this->lastRequest());
            self::assertIsArray($body["Message"]);
            self::assertIsArray($body["Message"]["Attachments"]);
            self::assertCount(2, $body["Message"]["Attachments"]);
            $attachment = $body["Message"]["Attachments"][0];
            self::assertIsArray($attachment);
            self::assertSame(base64_encode("file content"), $attachment["B64Content"]);
            self::assertIsArray($body["Message"]["InlineAttachments"]);
            $inline = $body["Message"]["InlineAttachments"][0];
            self::assertIsArray($inline);
            self::assertSame("img1", $inline["CID"]);
        } finally {
            unlink($file);
        }
    }

    public function testSendingWithoutAcceptedRecipient(): void
    {
        $this->queueJson(["Blocked" => ["Filtered" => [], "Invalid" => [["Email" => "bad@@example.com", "Token" => ""]]]]);
        $sending = $this->client->sendAPI->send(self::message()->addRecipientEmail("bad@@example.com"));
        self::assertFalse($sending->hasSendingId());
        self::assertSame(0, $sending->getSendingId());
        self::assertSame([], $sending->getOK());
        self::assertSame(["bad@@example.com"], $sending->getInvalidEmails());
    }

    public function testSendMultiple(): void
    {
        $this->queueJson([self::okAnswer(), ["SendingId" => 2, "Blocked" => ["Filtered" => [], "Invalid" => []], "OK" => []]]);
        $results = $this->client->sendAPI->sendMultiple([
            self::message()->addRecipientEmail("jane@example.com"),
            self::message()->addRecipientEmail("joe@example.com"),
        ]);
        self::assertCount(2, $results);
        self::assertSame(2, $results[1]->getSendingId());
        $body = self::jsonBody($this->lastRequest());
        self::assertTrue(array_is_list($body));
        self::assertCount(2, $body);
    }

    public function testDataQualityError(): void
    {
        $this->queueJson(["Code" => 406, "Message" => "Data quality is too bad.", "Reason" => "DATA_QUALITY", "Details" => ["x"]], 406);
        try {
            $this->client->sendAPI->send(self::message()->addRecipientEmail("jane@example.com"));
            self::fail("An exception was expected.");
        } catch (OxiMailingException $e) {
            self::assertSame(406, $e->getCode());
            self::assertSame(OxiMailingException::REASON_DATA_QUALITY, $e->getReason());
            self::assertSame(["x"], $e->getDetails());
        }
    }

    public function testCheckCapacity(): void
    {
        $this->queueJson([
            "CanSend" => false,
            "Reason" => "NOT_ENOUGH_CREDIT_DAY",
            "FailedIndex" => 0,
            "Details" => [[
                "NbMails" => 5000,
                "Date" => "2026-09-01T10:00:00+02:00",
                "Available" => -1,
                "SubscriptionPeriod" => ["Start" => "2026-08-15", "End" => "2026-09-14"],
                "DailyLimit" => 20000,
                "DailyUsed" => 18000,
                "DailyRemaining" => 2000,
            ]],
        ]);
        $check = $this->client->sendAPI->checkCapacity(5000, new DateTime("2026-09-01T10:00:00+02:00"));
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/send/check");
        self::assertSame(["NbMails" => 5000, "ScheduledDateTime" => "2026-09-01T10:00:00+02:00"], self::jsonBody($request));
        self::assertFalse($check->canSend());
        self::assertSame(CapacityCheck::REASON_NOT_ENOUGH_CREDIT_DAY, $check->getReason());
        self::assertSame(0, $check->getFailedIndex());
        $detail = $check->getDetails()[0];
        self::assertSame(-1, $detail->getAvailable());
        self::assertSame(2000, $detail->getDailyRemaining());
        self::assertSame(-1, $detail->getMaxPerSending(), "Missing limits mean no limit.");
        self::assertSame("2026-09-14", $detail->getSubscriptionPeriodEnd()?->format("Y-m-d"));

        $this->queueJson(["CanSend" => true, "Reason" => null, "FailedIndex" => null, "Details" => []]);
        self::assertTrue($this->client->sendAPI->checkCapacities([["nbMails" => 600], ["nbMails" => 600]])->canSend());
        self::assertSame([["NbMails" => 600], ["NbMails" => 600]], self::jsonBody($this->lastRequest()));
    }

    public function testScheduledSendings(): void
    {
        $this->queueJson([[
            "SendingId" => 77,
            "ScheduledDateTime" => "2026-12-01T10:00:00+01:00",
            "NbMails" => 10,
            "Subject" => "Hello",
            "From" => "news@example.com",
            "Campaign" => null,
        ]]);
        $scheduled = $this->client->sendAPI->getScheduled();
        self::assertNotNull($scheduled);
        self::assertSame("77", $scheduled[0]->getSendingId());
        self::assertSame(77, $scheduled[0]->getSendingIdAsInt());
        self::assertSame("", $scheduled[0]->getCampaign());
        self::assertSame(10, $scheduled[0]->getNbMails());

        $this->queueOk();
        self::assertTrue($this->client->sendAPI->deleteScheduled(77));
        self::assertRoute($this->lastRequest(), "DELETE", "/scheduled");
        self::assertSame(["sendingid" => "77"], self::query($this->lastRequest()));

        $this->queueNoContent();
        self::assertNull($this->client->sendAPI->getScheduled());
    }
}
