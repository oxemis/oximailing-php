<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * Detail of the capacity check of one sending (CapacityCheck::getDetails()).
 * -1 means "no limit" for getAvailable(), getCreditVolume(), getMaxPerSending(),
 * getDailyLimit() and getDailyRemaining().
 */
class CapacityCheckDetail extends ApiObject
{
    public const UNLIMITED = -1;

    private int $nbMails = 0;
    private ?DateTime $date = null;
    private int $available = 0;
    private bool $unlimited = false;
    private bool $subscriptionActive = false;
    private int $subscriptionVolume = 0;
    private ?DateTime $subscriptionPeriodStart = null;
    private ?DateTime $subscriptionPeriodEnd = null;
    private bool $creditActive = false;
    private int $creditVolume = 0;
    private int $alreadySent = 0;
    private int $alreadyScheduled = 0;
    private int $maxPerSending = self::UNLIMITED;
    private int $dailyLimit = self::UNLIMITED;
    private int $dailyUsed = 0;
    private int $dailyRemaining = self::UNLIMITED;

    protected function hydrate(Data $data): void
    {
        $this->nbMails = $data->int("NbMails");
        $this->date = $data->instant("Date");
        $this->available = $data->int("Available");
        $this->unlimited = $data->bool("Unlimited");
        $this->subscriptionActive = $data->bool("SubscriptionActive");
        $this->subscriptionVolume = $data->int("SubscriptionVolume");
        $period = $data->data("SubscriptionPeriod");
        $this->subscriptionPeriodStart = $period->day("Start");
        $this->subscriptionPeriodEnd = $period->day("End");
        $this->creditActive = $data->bool("CreditActive");
        $this->creditVolume = $data->int("CreditVolume");
        $this->alreadySent = $data->int("AlreadySent");
        $this->alreadyScheduled = $data->int("AlreadyScheduled");
        $this->maxPerSending = $data->int("MaxPerSending", self::UNLIMITED);
        $this->dailyLimit = $data->int("DailyLimit", self::UNLIMITED);
        $this->dailyUsed = $data->int("DailyUsed");
        $this->dailyRemaining = $data->int("DailyRemaining", self::UNLIMITED);
    }

    /** Number of emails checked. */
    public function getNbMails(): int
    {
        return $this->nbMails;
    }

    /** Date used for the check (a past date counts as an immediate sending). */
    public function getDate(): ?DateTime
    {
        return $this->date;
    }

    /** Volume still available at that date (-1: unlimited). */
    public function getAvailable(): int
    {
        return $this->available;
    }

    /** True when the pay-as-you-go credit is unlimited. */
    public function isUnlimited(): bool
    {
        return $this->unlimited;
    }

    /** Whether the subscription is valid at that date. */
    public function isSubscriptionActive(): bool
    {
        return $this->subscriptionActive;
    }

    /** Monthly volume of the subscription (0 if none at that date). */
    public function getSubscriptionVolume(): int
    {
        return $this->subscriptionVolume;
    }

    /** First day of the monthly period containing the date. */
    public function getSubscriptionPeriodStart(): ?DateTime
    {
        return $this->subscriptionPeriodStart;
    }

    /** Last day of the monthly period containing the date (included). */
    public function getSubscriptionPeriodEnd(): ?DateTime
    {
        return $this->subscriptionPeriodEnd;
    }

    /** Whether the pay-as-you-go credit is valid at that date. */
    public function isCreditActive(): bool
    {
        return $this->creditActive;
    }

    /** Remaining pay-as-you-go credit (-1: unlimited). */
    public function getCreditVolume(): int
    {
        return $this->creditVolume;
    }

    /** Emails already sent on the subscription over the period. */
    public function getAlreadySent(): int
    {
        return $this->alreadySent;
    }

    /** Emails already scheduled over the period and not sent yet. */
    public function getAlreadyScheduled(): int
    {
        return $this->alreadyScheduled;
    }

    /** Maximum number of emails per sending (-1: no limit). */
    public function getMaxPerSending(): int
    {
        return $this->maxPerSending;
    }

    /** Daily quota (-1: no limit). */
    public function getDailyLimit(): int
    {
        return $this->dailyLimit;
    }

    /** Emails already sent or scheduled on that day. */
    public function getDailyUsed(): int
    {
        return $this->dailyUsed;
    }

    /** Emails still allowed on that day (-1: no limit). */
    public function getDailyRemaining(): int
    {
        return $this->dailyRemaining;
    }
}
