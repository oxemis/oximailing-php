<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Tests;

use Oxemis\OxiMailing\Objects\CloudFile;
use Oxemis\OxiMailing\OxiMailingException;

final class CloudTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function file(string $name, string $type = "file"): array
    {
        return ["name" => $name, "modify" => "20261129102022", "size" => 20, "type" => $type, "http" => "https://files.example.com/" . $name, "path" => "/images"];
    }

    public function testSpace(): void
    {
        $this->queueJson(["max" => 500, "used_for_files" => 12.5, "used_for_campaigns" => 2, "available" => 485.5]);
        $space = $this->client->cloudAPI->getSpace();
        self::assertRoute($this->lastRequest(), "GET", "/cloud/space");
        self::assertSame(500.0, $space->getMax());
        self::assertSame(485.5, $space->getAvailable());
    }

    public function testListingsSendTrueOrFalse(): void
    {
        $this->queueJson([self::file("logo.png")]);
        $files = $this->client->cloudAPI->listFiles("/images", false);
        self::assertSame(["path" => "/images", "recursive" => "false"], self::query($this->lastRequest()));
        self::assertSame("logo.png", $files[0]->getName());
        self::assertSame("2026-11-29 10:20:22", $files[0]->getModifiedAt()?->format("Y-m-d H:i:s"));
        self::assertFalse($files[0]->isFolder());

        $this->queueJson([self::file("images", CloudFile::TYPE_DIR)]);
        $folders = $this->client->cloudAPI->listFolders();
        self::assertRoute($this->lastRequest(), "GET", "/cloud/folders");
        self::assertSame(["recursive" => "true"], self::query($this->lastRequest()));
        self::assertTrue($folders[0]->isFolder());

        $this->queueJson([self::file("offer.oximailing", CloudFile::TYPE_CAMPAIGN)]);
        $this->client->cloudAPI->listCampaigns();
        self::assertRoute($this->lastRequest(), "GET", "/cloud/campaigns");
        $this->queueJson([]);
        self::assertSame([], $this->client->cloudAPI->listCampaignFolders());
        self::assertRoute($this->lastRequest(), "GET", "/cloud/campaignsfolders");
    }

    public function testDownloadIsBinary(): void
    {
        $binary = "\x89PNG\r\n\x1a\n\x00\x01";
        $this->queueRaw($binary, 200, ["Content-Type" => "application/octet-stream"]);
        self::assertSame($binary, $this->client->cloudAPI->downloadFile("logo.png", "/images"));
        self::assertSame(["filename" => "logo.png", "path" => "/images"], self::query($this->lastRequest()));

        $this->queueRaw("campaign", 200);
        self::assertSame("campaign", $this->client->cloudAPI->downloadCampaign("offer.oximailing"));
        self::assertRoute($this->lastRequest(), "GET", "/cloud/campaign");
    }

    public function testUploadIsMultipart(): void
    {
        $this->queueJson(self::file("logo.png"));
        $file = $this->client->cloudAPI->uploadFileContent("PNGDATA", "logo.png", "/images", true);
        $request = $this->lastRequest();
        self::assertRoute($request, "POST", "/cloud/file");
        self::assertStringStartsWith("multipart/form-data", $request->getHeaderLine("Content-Type"));
        $body = (string)$request->getBody();
        self::assertStringContainsString('name="file"; filename="logo.png"', $body);
        self::assertStringContainsString("PNGDATA", $body);
        self::assertMatchesRegularExpression('/name="overwrite"\r\n.*\r\n\r\ntrue\r\n/s', $body);
        self::assertStringContainsString('name="path"', $body);
        self::assertSame("https://files.example.com/logo.png", $file->getHttp());
    }

    public function testUploadOfMissingLocalFile(): void
    {
        $this->expectException(OxiMailingException::class);
        $this->client->cloudAPI->uploadCampaign("/nonexistent/offer.oximailing");
    }

    public function testRenameMoveDelete(): void
    {
        $this->queueJson(self::file("new.png"));
        $this->client->cloudAPI->renameFile("old.png", "new.png", "/images", true);
        self::assertRoute($this->lastRequest(), "POST", "/cloud/file/rename");
        self::assertSame(["filename" => "old.png", "newname" => "new.png", "path" => "/images", "overwrite" => "true"], self::form($this->lastRequest()));

        $this->queueJson(self::file("offer.oximailing", CloudFile::TYPE_CAMPAIGN));
        $this->client->cloudAPI->moveCampaign("offer.oximailing", "/archive");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/campaign/move");
        self::assertSame(["filename" => "offer.oximailing", "target" => "/archive", "overwrite" => "false"], self::form($this->lastRequest()));

        $this->queueJson(self::file("b.oximailing", CloudFile::TYPE_CAMPAIGN));
        $this->client->cloudAPI->renameCampaign("a.oximailing", "b.oximailing");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/campaign/rename");

        $this->queueOk();
        self::assertTrue($this->client->cloudAPI->deleteFile("new.png", "/images"));
        self::assertRoute($this->lastRequest(), "DELETE", "/cloud/file");
        self::assertSame(["filename" => "new.png", "path" => "/images"], self::query($this->lastRequest()));

        $this->queueOk();
        self::assertTrue($this->client->cloudAPI->deleteCampaign("b.oximailing"));
        self::assertRoute($this->lastRequest(), "DELETE", "/cloud/campaign");
    }

    public function testFolders(): void
    {
        $this->queueOk();
        $this->client->cloudAPI->createFolder("2026", "/images");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/folders");
        self::assertSame(["foldername" => "2026", "path" => "/images"], self::form($this->lastRequest()));

        $this->queueOk();
        $this->client->cloudAPI->renameFolder("2026", "2027");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/folders/rename");
        self::assertSame(["foldername" => "2026", "newname" => "2027"], self::form($this->lastRequest()));

        $this->queueOk();
        $this->client->cloudAPI->deleteFolder("2027");
        self::assertRoute($this->lastRequest(), "DELETE", "/cloud/folders");

        $this->queueOk();
        $this->client->cloudAPI->createCampaignFolder("Archive");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/campaignsfolders");
        $this->queueOk();
        $this->client->cloudAPI->renameCampaignFolder("Archive", "Old");
        self::assertRoute($this->lastRequest(), "POST", "/cloud/campaignsfolders/rename");
        $this->queueOk();
        $this->client->cloudAPI->deleteCampaignFolder("Old");
        self::assertRoute($this->lastRequest(), "DELETE", "/cloud/campaignsfolders");
    }
}
