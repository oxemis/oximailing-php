# Changelog

All notable changes to this library are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-11-29

Compatible with 1.1.x: code written for 1.1 works without change. PHP 8.1 or higher is now required.

### Added

- New components, available as properties of the client:
  - `listsAPI`: contact lists (list, get, create, rename, delete) and their contacts (paginated read with
    the `x-contacts-*` counters, `iterateContacts()`, add with mode ignore / insert / update, delete).
  - `cloudAPI`: cloud space, files and folders (list, download, upload, rename, delete), and campaigns of
    the OxiMailing software and their folders (list, download, upload, rename, move, delete).
  - `callbacksAPI`: get, set and remove the callback URL of a tracking account.
  - `historyAPI`: sendings history (type, period, sending, source filters) and delivery logs.
  - `trackingAccountsAPI`: list and rename tracking accounts.
  - `toolsAPI`: SPF checker and links checker.
- `sendAPI`: `checkCapacity()` / `checkCapacities()` (POST /send/check), `sendMultiple()` and
  `sendJSONMultiple()` (several sendings in one call).
- `domainsAPI`: `setTrackingByDns()` and `setTrackingByFiles()` (PUT /domains/tracking), `checkSpf()`
  (GET /domains/checkspf), optional `$lng` on `getDomains()`, `getDomain()` and `addDomain()`.
- `blacklistsAPI` (unsubscribe lists) and `bouncesAPI`: `getEntries()` returning a page with the
  synchronisation counters (`limit`, `details`, `force`), `iterateEntries()`, `addEmails()` and
  `removeEmails()` for several addresses at once; `blacklistsAPI->getSyncInfo()` (counters of every
  tracking account in one call).
- `trackingAPI`: `getStatistics()` and `getStatisticsBySending()` (several sendings, or a period),
  `getReports()` (several sendings); `getEvents()` accepts several types (array or "open,click") and any
  `DateTimeInterface`.
- `Message`: `setUseBlacklist()`, `setNewSending()`, `setTrackingConsentCustomLink()`, `setList()`
  (send to a contact list), `addInlineAttachment()`, `addAttachment()`.
- `Recipient`: `addAttachment()` / `setAttachments()` (attachments for one recipient only) and
  `setTrackingConsent()`.
- `Attachment::fromContent()` and `InlineAttachment::fromContent()`: attachments built from a string.
- `User`: `getAICredits()`, `getDailyLimit()`, `getFeatures()`, `hasFeature()`, `getSubscription()`,
  `getSubscriptionUsedThisMonth()`, `getSubscriptionValidFrom()`, `getPremiumValidBefore()`,
  `getScheduledMaintenanceStart()`, `getScheduledMaintenanceEnd()`, `getTrackingAccountList()`.
- `Domain::getAuthDetail()`, `Sending::hasSendingId()` and `get*Emails()`, `ScheduledSending::getSendingIdAsInt()`,
  `Event::EVENT_TYPE_ALL`, `sendersAPI->getSenders()` (validated and pending senders in one call).
- `OxiMailingException`: `getReason()`, `getDetails()`, `getHttpStatus()`, `getResponseBody()`,
  `isNetworkError()` and the `REASON_*` constants.
- Client options (third parameter of the constructor): `base_url`, `timeout`, `connect_timeout`,
  `max_retries`, `user_agent`, `handler`.
- Every object built from the API has `getRawData()`.

### Fixed

- `blacklistsAPI->addEmailToBlacklist()`, `deleteEmailInBlacklist()`, `bouncesAPI->addEmailToBouncelist()`
  and `deleteEmailInBouncelist()` always failed (HTTP 400): they sent `email` instead of `emails`. The
  addresses are now sent in the body of the request.
- `domainsAPI->getReservedDomains()` failed with "class not found" (wrong case in a namespace).
- `Message`: the name, metadata or token of a recipient leaked to the next recipients that had none.
- `Message`: sending without `setSenderName()` failed, although the sender name is optional.
- `User::getSubcription()` and `getSubcriptionUsedThisMonth()` always returned 0.
- `User`, `Complaint`, `ScheduledSending`, `Event`, `ReservedDomain`: a null or missing field of the API no
  longer causes a `TypeError`. Date getters that crashed in this case now return `null`.
- `Sending`: reading the result of a sending where every recipient was blocked no longer fails
  (`getSendingId()` returns 0, see `hasSendingId()`).
- `sendersAPI->getValidatedSenders()` / `getPendingSenders()` no longer fail when there is no sender.
- `trackingAPI->getStatisticsForSendingId()` returns `null` instead of failing when no tracking is found.
- A valid but empty JSON answer (`[]`) is no longer reported as an invalid JSON answer.
- Network errors (DNS, timeout, connection refused) and answers without body are now reported as
  `OxiMailingException` (with the original exception as `getPrevious()`), instead of PHP errors.
- Calendar days of `User` (`getCreditsValidBefore()`, `getSubscriptionValidBefore()`...) are read at 00:00,
  Paris time: they are the last day of validity, included.
- Deprecations of PHP 8.4 (implicitly nullable parameters).

### Changed

- One HTTP client shared by every component (instead of one per component), standard
  `Authorization: Basic` header, JSON bodies sent with `Content-Type: application/json`.
- HTTP 429 (more than 10 requests per second) is retried up to 3 times, honouring `Retry-After`.
- Personal data (addresses) is sent in the body of the requests when the API allows it.
- Mapping of the API answers is case-insensitive and ignores unknown fields.
- `UserAPI::getUser()` and `DomainsAPI::getDomain()` declare their real return types (`User`, `?Domain`).
- PHP 8.1 or higher is required.

### Deprecated

- `Message::addAtachement()`: use `addAttachment()`.
- `User::getSubcription()`: use `getSubscription()`.
- `User::getSubcriptionUsedThisMonth()`: use `getSubscriptionUsedThisMonth()`.

## [1.1.2] - 2025-02-19

- README examples use generic addresses; SMTP server read only when the SMTP access is active.

## [1.1.1] - 2024-10-01

- Missing properties defined in `OxiMailingClient`.

## [1.1.0] - 2024-08-19

- Reply-To option of the message; DMARC status of the domains.

## [1.0.0] - 2024-04-17

- First release.
