<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use DateTimeZone;
use Oxemis\OxiMailing\Configuration;
use Oxemis\OxiMailing\Internal\Data;

/**
 * A file, a folder or a campaign stored on the OxiMailing cloud.
 *
 * @see https://api.oximailing.com/doc/#/cloud/get_cloud_files
 */
class CloudFile extends ApiObject
{
    public const TYPE_FILE = "file";
    public const TYPE_DIR = "dir";
    public const TYPE_CAMPAIGN = "campaign";

    private string $name = "";
    private string $modify = "";
    private int $size = 0;
    private string $type = "";
    private ?string $http = null;
    private string $path = "";

    protected function hydrate(Data $data): void
    {
        $this->name = $data->string("name");
        $this->modify = $data->string("modify");
        $this->size = $data->int("size");
        $this->type = $data->string("type");
        $this->http = $data->nullableString("http");
        $this->path = $data->string("path");
    }

    /** Name of the file or folder. */
    public function getName(): string
    {
        return $this->name;
    }

    /** Folder containing the file. */
    public function getPath(): string
    {
        return $this->path;
    }

    /** Size in bytes. */
    public function getSize(): int
    {
        return $this->size;
    }

    /** One of the TYPE_* constants: "file", "dir" or "campaign". */
    public function getType(): string
    {
        return $this->type;
    }

    public function isFolder(): bool
    {
        return $this->type === self::TYPE_DIR;
    }

    /** Public URL of the file, to use in your messages (null if not available). */
    public function getHttp(): ?string
    {
        return $this->http;
    }

    /** Last modification as sent by the API ("YYYYMMDDhhmmss", Paris time). */
    public function getModify(): string
    {
        return $this->modify;
    }

    /** Last modification (null if unknown). */
    public function getModifiedAt(): ?DateTime
    {
        if (preg_match('/^\d{14}/', $this->modify) !== 1) {
            return null;
        }
        $date = DateTime::createFromFormat('YmdHis', substr($this->modify, 0, 14), new DateTimeZone(Configuration::API_TIMEZONE));
        return $date === false ? null : $date;
    }
}
