<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Exception;
use ReflectionClass;

/**
 * A file attached to a message (Message::addAttachment()) or to one recipient only
 * (Recipient::addAttachment()).
 *
 * The content is read when the message is sent: either from a file (constructor) or from
 * a string (fromContent()). It is sent base64-encoded; mind the maximum size of an email.
 */
class Attachment
{
    /** @var string the file name (myfile.txt) */
    private string $fileName = "";

    /** @var string the file path (used to get the content), "" for an attachment built from a string */
    private string $filePath = "";

    /** @var string the MIME file type (text/plain) */
    private string $fileType = "";

    /** @var string|null content given with fromContent() */
    private ?string $content = null;

    /**
     * Attaches a file of the disk.
     *
     * @param string $filePath      Path of the file.
     * @param string|null $fileName Name shown to the recipient (default: the name of the file).
     * @param string|null $fileType MIME type (default: detected from the content, e.g. "application/pdf").
     * @throws Exception when the file doesn't exist or its type can't be detected
     */
    public function __construct(string $filePath, ?string $fileName = null, ?string $fileType = null)
    {
        if (!is_file($filePath)) {
            throw new Exception("File doesn't exist : $filePath");
        }

        $this->filePath = $filePath;
        $this->fileName = empty($fileName) ? basename($filePath) : $fileName;

        if (empty($fileType)) {
            $fileType = mime_content_type($filePath);
            if (!$fileType) {
                throw new Exception("Can't detect file type. Please specify it.");
            }
        }
        $this->fileType = $fileType;
    }

    /**
     * Builds an attachment from a string (a PDF generated in memory, for example).
     *
     * @param string $content  Raw content (not base64-encoded).
     * @param string $fileName Name shown to the recipient (e.g. "invoice-2026-001.pdf").
     * @param string $fileType MIME type (e.g. "application/pdf").
     */
    public static function fromContent(string $content, string $fileName, string $fileType): static
    {
        $attachment = (new ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $attachment->content = $content;
        $attachment->fileName = $fileName;
        $attachment->fileType = $fileType;
        return $attachment;
    }

    /** Name of the file, as shown to the recipient. */
    public function getFileName(): string
    {
        return $this->fileName;
    }

    /** Path of the file ("" for an attachment built with fromContent()). */
    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /** MIME type of the file. */
    public function getFileType(): string
    {
        return $this->fileType;
    }

    /**
     * Raw content of the attachment.
     *
     * @throws Exception when the file can't be read
     */
    public function getContent(): string
    {
        if (!is_null($this->content)) {
            return $this->content;
        }
        $content = @file_get_contents($this->filePath);
        if ($content === false) {
            throw new Exception("Can't read file : " . $this->filePath);
        }
        return $content;
    }

    /**
     * JSON representation expected by the API.
     *
     * @return array<string, string>
     * @throws Exception when the file can't be read
     * @internal
     */
    public function toApiArray(): array
    {
        return [
            "ContentType" => $this->getFileType(),
            "FileName" => $this->getFileName(),
            "B64Content" => base64_encode($this->getContent()),
        ];
    }
}
