<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use Oxemis\OxiMailing\Internal\Data;

/**
 * Usage of your OxiMailing cloud storage, in MB.
 *
 * @see https://api.oximailing.com/doc/#/cloud/get_cloud_space
 */
class CloudSpace extends ApiObject
{
    private float $max = 0.0;
    private float $usedForFiles = 0.0;
    private float $usedForCampaigns = 0.0;
    private float $available = 0.0;

    protected function hydrate(Data $data): void
    {
        $this->max = $data->float("max");
        $this->usedForFiles = $data->float("used_for_files");
        $this->usedForCampaigns = $data->float("used_for_campaigns");
        $this->available = $data->float("available");
    }

    /** Storage allowed for the account (MB). */
    public function getMax(): float
    {
        return $this->max;
    }

    /** Space used by files (images, attachments...), in MB. */
    public function getUsedForFiles(): float
    {
        return $this->usedForFiles;
    }

    /** Space used by campaigns of the OxiMailing software, in MB. */
    public function getUsedForCampaigns(): float
    {
        return $this->usedForCampaigns;
    }

    /** Remaining space (MB). */
    public function getAvailable(): float
    {
        return $this->available;
    }
}
