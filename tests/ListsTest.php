<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use Oxemis\OxiMailing\Components\ListsAPI;

final class ListsTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function list(int $id): array
    {
        return [
            "ListId" => $id,
            "ListName" => "Newsletter",
            "NbContacts" => 200,
            "ExtraFields" => ["CustomerName", "CustomerId"],
            "CreateAt" => "2026-01-01T10:00:00+01:00",
            "UpdateAt" => null,
        ];
    }

    public function testGetLists(): void
    {
        $this->queueJson([self::list(1)]);
        $lists = $this->client->listsAPI->getLists();
        self::assertRoute($this->lastRequest(), "GET", "/lists");
        self::assertSame([], self::query($this->lastRequest()));
        self::assertSame(1, $lists[0]->getId());
        self::assertSame("Newsletter", $lists[0]->getName());
        self::assertSame(200, $lists[0]->getNbContacts());
        self::assertSame(["CustomerName", "CustomerId"], $lists[0]->getExtraFields());
        self::assertSame("2026-01-01", $lists[0]->getCreatedAt()?->format("Y-m-d"));
        self::assertNull($lists[0]->getUpdatedAt());

        $this->queueJson([[
            "ListId" => 2,
            "ListName" => "Customers",
            "NbContacts" => null,
            "ExtraFields" => [["key" => "CustomerName", "label" => "Customer name", "type" => "text"]],
            "BaseFields" => [["key" => "trackingConsent", "label" => "Consentement au suivi", "type" => "boolean"]],
        ]]);
        $lists = $this->client->listsAPI->getLists(true, false);
        self::assertSame(["withTypes" => "true", "withCounts" => "0"], self::query($this->lastRequest()));
        self::assertNull($lists[0]->getNbContacts());
        self::assertSame(["CustomerName"], $lists[0]->getExtraFields());
        self::assertSame("text", $lists[0]->getExtraFieldDefinitions()[0]["type"]);
        self::assertSame("trackingConsent", $lists[0]->getBaseFields()[0]["key"]);

        $this->queueNoContent();
        self::assertSame([], $this->client->listsAPI->getLists());
    }

    public function testGetList(): void
    {
        $this->queueJson(self::list(3));
        self::assertSame(3, $this->client->listsAPI->getList(3)?->getId());
        self::assertRoute($this->lastRequest(), "GET", "/lists/3");

        $this->queueJson(["Code" => 404, "Message" => "List not found"], 404);
        self::assertNull($this->client->listsAPI->getList(99));
    }

    public function testCreateRenameDelete(): void
    {
        $this->queueJson(self::list(4));
        $list = $this->client->listsAPI->createList("Newsletter", ["CustomerName", "CustomerId"]);
        self::assertSame(4, $list->getId());
        self::assertRoute($this->lastRequest(), "POST", "/lists");
        self::assertSame(["name" => "Newsletter", "structure" => "CustomerName;CustomerId"], self::form($this->lastRequest()));

        $this->queueJson(self::list(4));
        $this->client->listsAPI->renameList(4, "Renamed");
        self::assertRoute($this->lastRequest(), "POST", "/lists/4/rename");
        self::assertSame(["name" => "Renamed"], self::form($this->lastRequest()));

        $this->queueOk();
        self::assertTrue($this->client->listsAPI->deleteList(4));
        self::assertRoute($this->lastRequest(), "DELETE", "/lists/4");
    }

    public function testGetContactsReadsThePaginationHeaders(): void
    {
        $this->queueJson(
            [["id" => 1, "email" => "jane@example.com", "CustomerName" => "Jane"]],
            200,
            ["x-contacts-from" => "50", "x-contacts-to" => "51", "x-contacts-nbcontacts" => "120"]
        );
        $page = $this->client->listsAPI->getContacts(4, 50, 50);
        self::assertRoute($this->lastRequest(), "GET", "/lists/4/contacts");
        self::assertSame(["limit" => "50", "offset" => "50"], self::query($this->lastRequest()));
        self::assertSame("jane@example.com", $page->getContacts()[0]["email"]);
        self::assertSame(50, $page->getFrom());
        self::assertSame(51, $page->getTo());
        self::assertSame(120, $page->getTotal());
    }

    public function testIterateContacts(): void
    {
        $this->queueJson([["id" => 1, "email" => "a@example.com"], ["id" => 2, "email" => "b@example.com"]], 200, ["x-contacts-nbcontacts" => "3"]);
        $this->queueJson([["id" => 3, "email" => "c@example.com"]], 200, ["x-contacts-nbcontacts" => "3"]);
        $emails = [];
        foreach ($this->client->listsAPI->iterateContacts(4, 2) as $contact) {
            $emails[] = $contact["email"];
        }
        self::assertSame(["a@example.com", "b@example.com", "c@example.com"], $emails);
        self::assertSame(["limit" => "2", "offset" => "2"], self::query($this->request(1)));
    }

    public function testAddContactsInTheBody(): void
    {
        $this->queueJson(["added" => 2, "invalid" => 0, "ignored" => 1, "updated" => 0]);
        $result = $this->client->listsAPI->addContacts(4, [
            "jane@example.com" => ["CustomerName" => "Jane"],
            "joe@example.com" => ["CustomerName" => "Joe"],
        ], ListsAPI::MODE_UPDATE);
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/lists/4/contacts");
        self::assertSame("", $request->getUri()->getQuery());
        $form = self::form($request);
        self::assertSame("update", $form["mode"]);
        self::assertSame('{"jane@example.com":{"CustomerName":"Jane"},"joe@example.com":{"CustomerName":"Joe"}}', $form["contacts"]);
        self::assertSame(2, $result->getAdded());
        self::assertSame(1, $result->getIgnored());

        $this->queueJson(["added" => 2]);
        $this->client->listsAPI->addContacts(4, ["jane@example.com", "joe@example.com"]);
        self::assertSame('["jane@example.com","joe@example.com"]', self::form($this->lastRequest())["contacts"]);

        $this->queueJson(["added" => 1]);
        $this->client->listsAPI->addContacts(4, [["email" => "jane@example.com", "CustomerName" => "Jane"]]);
        self::assertSame('{"jane@example.com":{"CustomerName":"Jane"}}', self::form($this->lastRequest())["contacts"]);
    }

    public function testDeleteContacts(): void
    {
        $this->queueJson(["deleted" => 1, "not_found" => 1]);
        $result = $this->client->listsAPI->deleteContacts(4, ["jane@example.com", "unknown@example.com"]);
        self::assertRoute($this->lastRequest(), "DELETE", "/lists/4/contacts");
        self::assertSame(["emails" => "jane@example.com;unknown@example.com"], self::query($this->lastRequest()));
        self::assertSame(1, $result->getDeleted());
        self::assertSame(1, $result->getNotFound());
    }
}
