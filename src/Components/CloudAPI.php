<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\CloudFile;
use Oxemis\OxiMailing\Objects\CloudSpace;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * OxiMailing cloud: files used in your messages (images, documents...), with a public URL,
 * and campaigns of the OxiMailing software (".oximailing" and former ".emailing" files).
 *
 * $path is the folder ("" or "/" = root, "/images/2026" = subfolder).
 *
 * @see https://api.oximailing.com/doc/#/cloud
 */
class CloudAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the usage of your cloud storage (MB).
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_space
     */
    public function getSpace(): CloudSpace
    {
        return CloudSpace::fromData(Data::of($this->call("GET", "/cloud/space")->json()));
    }

    // ----------------------------------------------------------------------------------------
    // Files
    // ----------------------------------------------------------------------------------------

    /**
     * Lists the files of a folder.
     *
     * @param string $path    Folder ("" = root).
     * @param bool $recursive Also list the files of the subfolders (default).
     * @return list<CloudFile>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_files
     */
    public function listFiles(string $path = "", bool $recursive = true): array
    {
        return $this->listing("/cloud/files", $path, $recursive);
    }

    /**
     * Downloads a file.
     *
     * @param string $fileName Name of the file.
     * @param string $path     Folder of the file ("" = root).
     * @return string Raw content of the file.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_file
     */
    public function downloadFile(string $fileName, string $path = ""): string
    {
        return $this->download("/cloud/file", $fileName, $path);
    }

    /**
     * Uploads a file of the disk.
     *
     * @param string $localFile      Path of the file to upload.
     * @param string $path           Destination folder ("" = root).
     * @param bool $overwrite        Replace a file of the same name.
     * @param string|null $fileName  Name on the cloud (default: name of the local file).
     * @return CloudFile The uploaded file (with its public URL in getHttp()).
     * @throws OxiMailingException also when the local file can't be read
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_file
     */
    public function uploadFile(string $localFile, string $path = "", bool $overwrite = false, ?string $fileName = null): CloudFile
    {
        return $this->uploadFileContent(self::readLocalFile($localFile), $fileName ?? basename($localFile), $path, $overwrite);
    }

    /**
     * Uploads a file from a string.
     *
     * @param string $content   Raw content.
     * @param string $fileName  Name on the cloud (e.g. "logo.png").
     * @param string $path      Destination folder ("" = root).
     * @param bool $overwrite   Replace a file of the same name.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_file
     */
    public function uploadFileContent(string $content, string $fileName, string $path = "", bool $overwrite = false): CloudFile
    {
        return $this->upload("/cloud/file", $content, $fileName, $path, $overwrite);
    }

    /**
     * Renames a file.
     *
     * @param string $fileName Current name.
     * @param string $newName  New name.
     * @param string $path     Folder of the file ("" = root).
     * @param bool $overwrite  Replace a file named $newName.
     * @return CloudFile The renamed file.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_file_rename
     */
    public function renameFile(string $fileName, string $newName, string $path = "", bool $overwrite = false): CloudFile
    {
        $json = $this->callWithForm("POST", "/cloud/file/rename", [
            "filename" => $fileName,
            "newname" => $newName,
            "path" => self::path($path),
            "overwrite" => self::bool($overwrite),
        ])->json();
        return CloudFile::fromData(Data::of($json));
    }

    /**
     * Deletes a file.
     *
     * @param string $fileName Name of the file.
     * @param string $path     Folder of the file ("" = root).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/delete_cloud_file
     */
    public function deleteFile(string $fileName, string $path = ""): bool
    {
        $this->call("DELETE", "/cloud/file", ["filename" => $fileName, "path" => self::path($path)]);
        return true;
    }

    // ----------------------------------------------------------------------------------------
    // Folders
    // ----------------------------------------------------------------------------------------

    /**
     * Lists the folders of the files.
     *
     * @param string $path    Parent folder ("" = root).
     * @param bool $recursive Also list the subfolders (default).
     * @return list<CloudFile>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_folders
     */
    public function listFolders(string $path = "", bool $recursive = true): array
    {
        return $this->listing("/cloud/folders", $path, $recursive);
    }

    /**
     * Creates a folder.
     *
     * @param string $folderName Name of the new folder.
     * @param string $path       Parent folder ("" = root).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_folders
     */
    public function createFolder(string $folderName, string $path = ""): bool
    {
        $this->callWithForm("POST", "/cloud/folders", ["foldername" => $folderName, "path" => self::path($path)]);
        return true;
    }

    /**
     * Renames a folder.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_folders_rename
     */
    public function renameFolder(string $folderName, string $newName, string $path = ""): bool
    {
        $this->callWithForm("POST", "/cloud/folders/rename", [
            "foldername" => $folderName,
            "newname" => $newName,
            "path" => self::path($path),
        ]);
        return true;
    }

    /**
     * Deletes a folder.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/delete_cloud_folders
     */
    public function deleteFolder(string $folderName, string $path = ""): bool
    {
        $this->call("DELETE", "/cloud/folders", ["foldername" => $folderName, "path" => self::path($path)]);
        return true;
    }

    // ----------------------------------------------------------------------------------------
    // Campaigns of the OxiMailing software
    // ----------------------------------------------------------------------------------------

    /**
     * Lists the campaigns of the OxiMailing software stored on the cloud.
     *
     * @param string $path    Folder ("" = root).
     * @param bool $recursive Also list the campaigns of the subfolders (default).
     * @return list<CloudFile>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_campaigns
     */
    public function listCampaigns(string $path = "", bool $recursive = true): array
    {
        return $this->listing("/cloud/campaigns", $path, $recursive);
    }

    /**
     * Downloads a campaign file.
     *
     * @return string Raw content of the file.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_campaign
     */
    public function downloadCampaign(string $fileName, string $path = ""): string
    {
        return $this->download("/cloud/campaign", $fileName, $path);
    }

    /**
     * Uploads a campaign file. Its name must end with ".oximailing" (or ".emailing", former software).
     *
     * @param string $localFile     Path of the file to upload.
     * @param string $path          Destination folder ("" = root).
     * @param bool $overwrite       Replace a campaign of the same name.
     * @param string|null $fileName Name on the cloud (default: name of the local file).
     * @throws OxiMailingException also when the local file can't be read
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_campaign
     */
    public function uploadCampaign(string $localFile, string $path = "", bool $overwrite = false, ?string $fileName = null): CloudFile
    {
        return $this->upload("/cloud/campaign", self::readLocalFile($localFile), $fileName ?? basename($localFile), $path, $overwrite);
    }

    /**
     * Renames a campaign (the new name must keep the extension of the file).
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_campaign_rename
     */
    public function renameCampaign(string $fileName, string $newName, string $path = "", bool $overwrite = false): CloudFile
    {
        $json = $this->callWithForm("POST", "/cloud/campaign/rename", [
            "filename" => $fileName,
            "newname" => $newName,
            "path" => self::path($path),
            "overwrite" => self::bool($overwrite),
        ])->json();
        return CloudFile::fromData(Data::of($json));
    }

    /**
     * Moves a campaign to another folder.
     *
     * @param string $fileName   Name of the campaign.
     * @param string $targetPath Destination folder.
     * @param string $path       Current folder ("" = root).
     * @param bool $overwrite    Replace a campaign of the same name in the destination.
     * @return CloudFile The moved campaign.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_campaign_move
     */
    public function moveCampaign(string $fileName, string $targetPath, string $path = "", bool $overwrite = false): CloudFile
    {
        $json = $this->callWithForm("POST", "/cloud/campaign/move", [
            "filename" => $fileName,
            "target" => $targetPath,
            "path" => self::path($path),
            "overwrite" => self::bool($overwrite),
        ])->json();
        return CloudFile::fromData(Data::of($json));
    }

    /**
     * Deletes a campaign.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/delete_cloud_campaign
     */
    public function deleteCampaign(string $fileName, string $path = ""): bool
    {
        $this->call("DELETE", "/cloud/campaign", ["filename" => $fileName, "path" => self::path($path)]);
        return true;
    }

    /**
     * Lists the folders of the campaigns.
     *
     * @return list<CloudFile>
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/get_cloud_campaignsfolders
     */
    public function listCampaignFolders(string $path = "", bool $recursive = true): array
    {
        return $this->listing("/cloud/campaignsfolders", $path, $recursive);
    }

    /**
     * Creates a folder of campaigns.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_campaignsfolders
     */
    public function createCampaignFolder(string $folderName, string $path = ""): bool
    {
        $this->callWithForm("POST", "/cloud/campaignsfolders", ["foldername" => $folderName, "path" => self::path($path)]);
        return true;
    }

    /**
     * Renames a folder of campaigns.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/post_cloud_campaignsfolders_rename
     */
    public function renameCampaignFolder(string $folderName, string $newName, string $path = ""): bool
    {
        $this->callWithForm("POST", "/cloud/campaignsfolders/rename", [
            "foldername" => $folderName,
            "newname" => $newName,
            "path" => self::path($path),
        ]);
        return true;
    }

    /**
     * Deletes a folder of campaigns.
     *
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/cloud/delete_cloud_campaignsfolders
     */
    public function deleteCampaignFolder(string $folderName, string $path = ""): bool
    {
        $this->call("DELETE", "/cloud/campaignsfolders", ["foldername" => $folderName, "path" => self::path($path)]);
        return true;
    }

    // ----------------------------------------------------------------------------------------

    /**
     * @return list<CloudFile>
     * @throws OxiMailingException
     */
    private function listing(string $route, string $path, bool $recursive): array
    {
        $json = $this->call("GET", $route, ["path" => self::path($path), "recursive" => self::bool($recursive)])->json();
        $result = [];
        foreach (Data::listOf($json) as $file) {
            $result[] = CloudFile::fromData($file);
        }
        return $result;
    }

    /**
     * @throws OxiMailingException
     */
    private function download(string $route, string $fileName, string $path): string
    {
        return $this->call("GET", $route, ["filename" => $fileName, "path" => self::path($path)], [
            "headers" => ["Accept" => "*/*"],
        ])->getBody();
    }

    /**
     * @throws OxiMailingException
     */
    private function upload(string $route, string $content, string $fileName, string $path, bool $overwrite): CloudFile
    {
        $parts = [
            ["name" => "file", "contents" => $content, "filename" => $fileName],
            ["name" => "overwrite", "contents" => self::bool($overwrite)],
        ];
        $folder = self::path($path);
        if (!is_null($folder)) {
            $parts[] = ["name" => "path", "contents" => $folder];
        }
        return CloudFile::fromData(Data::of($this->callWithMultipart("POST", $route, $parts)->json()));
    }

    /** The Cloud of the API expects the strings "true" / "false" (Guzzle would send "1"). */
    private static function bool(bool $value): string
    {
        return $value ? "true" : "false";
    }

    private static function path(string $path): ?string
    {
        return $path === "" ? null : $path;
    }

    /**
     * @throws OxiMailingException
     */
    private static function readLocalFile(string $localFile): string
    {
        $content = is_file($localFile) ? @file_get_contents($localFile) : false;
        if ($content === false) {
            throw new OxiMailingException("Can't read file : " . $localFile);
        }
        return $content;
    }
}
