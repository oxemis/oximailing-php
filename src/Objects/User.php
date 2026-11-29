<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use Oxemis\OxiMailing\Internal\Data;

/**
 * Information about your OxiMailing account (answer of GET /user).
 *
 * Calendar days (getCreditsValidBefore(), getSubscriptionValidFrom(), getSubscriptionValidBefore())
 * are returned at 00:00, Paris time, and are the last (or first) day of validity, included.
 *
 * @see https://api.oximailing.com/doc/#/user/get_user
 */
class User extends ApiObject
{
    /** Feature flag: recipients may carry their own attachments (Recipient::addAttachment()). */
    public const FEATURE_RECIPIENT_ATTACHMENTS = "RecipientAttachments";

    private string $companyName = "";
    private int $credits = 0;
    private int $aiCredits = 0;
    private ?DateTime $creditsValidBefore = null;
    private ?int $dailyLimit = null;
    /** @var list<string> */
    private array $features = [];
    private int $subscription = 0;
    private ?DateTime $subscriptionValidFrom = null;
    private ?DateTime $subscriptionValidBefore = null;
    private int $subscriptionUsedThisMonth = 0;
    private ?int $subscriptionRenewDay = null;
    private ?string $dedicatedIp = null;
    private ?string $dedicatedDomain = null;
    private ?DateTime $premiumValidBefore = null;
    private ?bool $smtpAccessActive = false;
    private ?string $smtpAccessServer = null;
    private ?DateTime $scheduledMaintenanceStart = null;
    private ?DateTime $scheduledMaintenanceEnd = null;
    /** @var array<int, array{ID: string, Caption: string}> */
    private array $trackingAccounts = [];

    protected function hydrate(Data $data): void
    {
        $this->companyName = $data->string("CompanyName");
        $this->credits = $data->int("Credits");
        $this->aiCredits = $data->int("AICredits");
        $this->creditsValidBefore = $data->day("CreditsValidBefore");
        $this->dailyLimit = $data->nullableInt("DailyLimit");
        $this->features = $data->stringList("Features");
        $this->subscription = $data->int("Subscription");
        $this->subscriptionValidFrom = $data->day("SubscriptionValidFrom");
        $this->subscriptionValidBefore = $data->day("SubscriptionValidBefore");
        $this->subscriptionUsedThisMonth = $data->int("SubscriptionUsedThisMonth");
        $this->subscriptionRenewDay = $data->nullableInt("SubscriptionRenewDay");
        $this->dedicatedIp = self::emptyToNull($data->nullableString("DedicatedIp"));
        $this->dedicatedDomain = self::emptyToNull($data->nullableString("DedicatedDomain"));
        $this->premiumValidBefore = $data->dayOrInstant("PremiumValidBefore");

        $smtp = $data->data("SMTPAccess");
        $this->smtpAccessActive = $smtp->bool("Active");
        $this->smtpAccessServer = $this->smtpAccessActive ? self::emptyToNull($smtp->nullableString("Server")) : null;

        $maintenance = $data->data("ScheduledMaintenance");
        $this->scheduledMaintenanceStart = $maintenance->instant("Start");
        $this->scheduledMaintenanceEnd = $maintenance->instant("End");

        $this->trackingAccounts = [];
        foreach ($data->dataList("TrackingAccounts") as $account) {
            $this->trackingAccounts[] = ["ID" => $account->string("ID"), "Caption" => $account->string("Caption")];
        }
    }

    /** Name of the company or the organization. */
    public function getCompanyName(): string
    {
        return $this->companyName;
    }

    protected function setCompanyName(?string $companyName): void
    {
        $this->companyName = $companyName ?? "";
    }

    /** Number of remaining pay-as-you-go credits (1 credit = 1 email). */
    public function getCredits(): int
    {
        return $this->credits;
    }

    protected function setCredits(?int $credits): void
    {
        $this->credits = $credits ?? 0;
    }

    /** Number of remaining AI credits (AI features of the OxiMailing applications). */
    public function getAICredits(): int
    {
        return $this->aiCredits;
    }

    /** Last day of validity of the pay-as-you-go credits, included (null if none). */
    public function getCreditsValidBefore(): ?DateTime
    {
        return $this->creditsValidBefore;
    }

    protected function setCreditsValidBefore(?string $creditsValidBefore): void
    {
        $this->creditsValidBefore = Data::parseDay($creditsValidBefore);
    }

    /** Maximum number of emails that can be sent per day (null if not given by the API). */
    public function getDailyLimit(): ?int
    {
        return $this->dailyLimit;
    }

    /**
     * Optional features of the API, to check before relying on them (see the FEATURE_* constants).
     *
     * @return list<string>
     */
    public function getFeatures(): array
    {
        return $this->features;
    }

    /** True if the API announces this feature (e.g. User::FEATURE_RECIPIENT_ATTACHMENTS). */
    public function hasFeature(string $feature): bool
    {
        foreach ($this->features as $f) {
            if (strcasecmp($f, $feature) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Monthly volume of the current or upcoming subscription (0 if none).
     * Check getSubscriptionValidFrom() to know whether it has started.
     */
    public function getSubscription(): int
    {
        return $this->subscription;
    }

    /**
     * @deprecated 1.2.0 Misspelled, use getSubscription(). This method always returned 0 before 1.2.0.
     */
    public function getSubcription(): int
    {
        return $this->getSubscription();
    }

    protected function setSubscription(?int $subscription): void
    {
        $this->subscription = $subscription ?? 0;
    }

    /**
     * @deprecated 1.2.0 Misspelled, use setSubscription().
     */
    protected function setSubcription(?int $subcription): void
    {
        $this->setSubscription($subcription);
    }

    /** First day of the subscription; null when it has already started (or when there is none). */
    public function getSubscriptionValidFrom(): ?DateTime
    {
        return $this->subscriptionValidFrom;
    }

    /** Last day of the subscription, included (null if none). */
    public function getSubscriptionValidBefore(): ?DateTime
    {
        return $this->subscriptionValidBefore;
    }

    protected function setSubscriptionValidBefore(?string $subscriptionValidBefore): void
    {
        $this->subscriptionValidBefore = Data::parseDay($subscriptionValidBefore);
    }

    /** Number of subscription credits used during the current monthly period. */
    public function getSubscriptionUsedThisMonth(): int
    {
        return $this->subscriptionUsedThisMonth;
    }

    /**
     * @deprecated 1.2.0 Misspelled, use getSubscriptionUsedThisMonth(). This method always returned 0 before 1.2.0.
     */
    public function getSubcriptionUsedThisMonth(): int
    {
        return $this->getSubscriptionUsedThisMonth();
    }

    protected function setSubscriptionUsedThisMonth(?int $subscriptionUsedThisMonth): void
    {
        $this->subscriptionUsedThisMonth = $subscriptionUsedThisMonth ?? 0;
    }

    /**
     * @deprecated 1.2.0 Misspelled, use setSubscriptionUsedThisMonth().
     */
    protected function setSubcriptionUsedThisMonth(?int $subcriptionUsedThisMonth): void
    {
        $this->setSubscriptionUsedThisMonth($subcriptionUsedThisMonth);
    }

    /** Day of the month on which the subscription credits are reset (null if no subscription). */
    public function getSubscriptionRenewDay(): ?int
    {
        return $this->subscriptionRenewDay;
    }

    protected function setSubscriptionRenewDay(?int $subscriptionRenewDay): void
    {
        $this->subscriptionRenewDay = $subscriptionRenewDay;
    }

    /** Dedicated IP address (premium offer), null if none. */
    public function getDedicatedIp(): ?string
    {
        return $this->dedicatedIp;
    }

    protected function setDedicatedIp(?string $dedicatedIp): void
    {
        $this->dedicatedIp = self::emptyToNull($dedicatedIp);
    }

    /** Dedicated domain (premium offer with a dedicated server), null if none. */
    public function getDedicatedDomain(): ?string
    {
        return $this->dedicatedDomain;
    }

    protected function setDedicatedDomain(?string $dedicatedDomain): void
    {
        $this->dedicatedDomain = self::emptyToNull($dedicatedDomain);
    }

    /** Expiration date of the premium option (null if none). */
    public function getPremiumValidBefore(): ?DateTime
    {
        return $this->premiumValidBefore;
    }

    /** True if the SMTP access (premium) is activated. */
    public function getSmtpAccessActive(): ?bool
    {
        return $this->smtpAccessActive;
    }

    protected function setSmtpAccessActive(?bool $smtpAccessActive): void
    {
        $this->smtpAccessActive = $smtpAccessActive;
    }

    /** SMTP server to use when the SMTP access is active (null otherwise). */
    public function getSmtpAccessServer(): ?string
    {
        return $this->smtpAccessServer;
    }

    protected function setSmtpAccessServer(?string $smtpAccessServer): void
    {
        $this->smtpAccessServer = $smtpAccessServer;
    }

    /** Start of the next scheduled maintenance of our services (null if none is planned). */
    public function getScheduledMaintenanceStart(): ?DateTime
    {
        return $this->scheduledMaintenanceStart;
    }

    /** End of the next scheduled maintenance of our services (null if none is planned). */
    public function getScheduledMaintenanceEnd(): ?DateTime
    {
        return $this->scheduledMaintenanceEnd;
    }

    /**
     * Tracking accounts: each item has "ID" (the tracking account ID used in API calls) and
     * "Caption" (its internal name). See also getTrackingAccountList().
     *
     * @return array<int, array{ID: string, Caption: string}>
     */
    public function getTrackingAccounts(): array
    {
        return $this->trackingAccounts;
    }

    /**
     * Tracking accounts, as objects.
     *
     * @return list<TrackingAccount>
     */
    public function getTrackingAccountList(): array
    {
        $result = [];
        foreach ($this->trackingAccounts as $account) {
            $result[] = TrackingAccount::fromArray($account);
        }
        return $result;
    }

    /**
     * @param array<int, array{ID: string, Caption: string}>|null $trackingAccounts
     */
    protected function setTrackingAccounts(?array $trackingAccounts): void
    {
        $this->trackingAccounts = $trackingAccounts ?? [];
    }

    private static function emptyToNull(?string $value): ?string
    {
        return (is_null($value) || trim($value) === "") ? null : $value;
    }
}
