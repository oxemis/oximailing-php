<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Exception;

/**
 * An inline attachment: a file (usually an image) embedded in the HTML of the message
 * and referenced by its content ID:
 *
 *     <img src="cid:logo"/>
 *
 * The content ID MUST be unique within a message.
 */
class InlineAttachment extends Attachment
{
    /** @var string The content-id used in the message, it MUST be unique for each inline attachment */
    private string $CID = "";

    /**
     * @param string $filePath      Path of the file.
     * @param string|null $fileName Name of the file (default: the name of the file on disk).
     * @param string|null $fileType MIME type (default: detected, e.g. "image/png").
     * @param string|null $CID      Content ID used in the HTML as "cid:..." (default: a unique ID, see getCID()).
     * @throws Exception when the file doesn't exist or its type can't be detected
     */
    public function __construct(string $filePath, ?string $fileName = null, ?string $fileType = null, ?string $CID = null)
    {
        $this->CID = empty($CID) ? uniqid() : $CID;
        parent::__construct($filePath, $fileName, $fileType);
    }

    /**
     * Builds an inline attachment from a string.
     *
     * @param string $content     Raw content (not base64-encoded).
     * @param string $fileName    Name of the file (e.g. "logo.png").
     * @param string $fileType    MIME type (e.g. "image/png").
     * @param string|null $cid    Content ID used in the HTML as "cid:..." (default: a unique ID).
     */
    public static function fromContent(string $content, string $fileName, string $fileType, ?string $cid = null): static
    {
        $attachment = parent::fromContent($content, $fileName, $fileType);
        $attachment->CID = empty($cid) ? uniqid() : $cid;
        return $attachment;
    }

    /** Content ID, to use in the HTML as src="cid:...". */
    public function getCID(): string
    {
        return $this->CID;
    }

    /**
     * @return array<string, string>
     * @throws Exception when the file can't be read
     * @internal
     */
    public function toApiArray(): array
    {
        $result = parent::toApiArray();
        $result["CID"] = $this->CID;
        return $result;
    }
}
