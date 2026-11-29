<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Objects;

use DateTime;
use DateTimeInterface;
use Exception;
use JsonSerializable;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * A message to send with SendAPI::send(), with its recipients and its options.
 *
 * Recipients are either named recipients (addRecipient(), addRecipientEmail()) or a contact
 * list managed in OxiMailing (setList()), never both.
 *
 * Special links and attributes of the HTML:
 * - href="#UNSUB#": unsubscribe link (the recipient is added to the unsubscribe list of the
 *   tracking account); href="#UNSUBALL#": unsubscribe from all your tracking accounts;
 * - href="#TRCKCONSENT#": link to the page where the recipient manages its consent to tracking
 *   (legal requirement in France since July 2026, see setTrackingConsentCustomLink());
 * - data-notrack="1" on a link: the link is not tracked (kept as is, the attribute is removed).
 * These links require tracking: the API enables it when they are present.
 *
 * @see https://api.oximailing.com/doc/#/send/post_send
 */
class Message implements JsonSerializable
{
    public const MESSAGE_FORMAT_HTML = "html";
    public const MESSAGE_FORMAT_TXT = "txt";

    /** @var array<int, Recipient> List of recipients */
    private array $recipients = array();
    /** @var bool Allows duplicates in recipients list */
    private bool $allowDuplicates = false;
    /** @var string Campaign name allows you to group sendings */
    private string $campaignName = "";
    /** @var DateTime|null The date and time you wish to send messages (if null: send immediately) */
    private ?DateTime $scheduledDateTime = null;
    /** @var bool Allows you to track events on the message */
    private bool $trackEmails = false;
    /** @var string Allows you to specify the tracking account you want to use (if not specified, the default account is used) */
    private string $trackingLogin = "";
    /** @var array<int, string> List of CCs e-mails */
    private array $cc = array();
    /** @var array<int, string> List of Reply-To e-mails */
    private array $replyTo = array();
    /** @var array<int, string> List of BCCs e-mails */
    private array $bcc = array();
    /** @var array<int, Attachment> Attachments of the message */
    private array $attachments = array();
    /** @var array<int, Header> Custom headers of the message */
    private array $customHeaders = array();
    /** @var string The format of the message. Can be MESSAGE_FORMAT_HTML ou MESSAGE_FORMAT_TXT */
    private string $format = Message::MESSAGE_FORMAT_HTML;
    /** @var string The HTML Message content */
    private string $htmlMessage = "";
    /** @var array<int, InlineAttachment> Inline attachments of the message */
    private array $inlineAttachments = array();
    /** @var string Sender email address */
    private string $sender = "";
    /** @var string Sender name */
    private string $senderName = "";
    /** @var string Subject of the message */
    private string $subject = "";
    /** @var string The TEXT message content.
     *  If you set the HTML format and not the TEXT part, this one is automatically generated for you.
     */
    private string $txtMessage = "";
    /** @var bool|null false to skip the unsubscribe list (premium), null = default of the API (true) */
    private ?bool $useBlacklist = null;
    /** @var bool force a new SendingId for this call */
    private bool $newSending = false;
    /** @var string URL of your own tracking-consent page */
    private string $trackingConsentCustomLink = "";
    /** @var int|null ID of the contact list to send to */
    private ?int $listId = null;
    /** @var string template of the display name of the contacts of the list */
    private string $listNameTemplate = "";

    /**
     * Get the list of attachments.
     *
     * @return array<int, Attachment>
     */
    public function getAttachments(): array
    {
        return $this->attachments;
    }

    /**
     * Set this list of "Attachment"s as message attachments (sent to every recipient).
     *
     * @param array<int, Attachment> $attachments
     * @return $this
     */
    public function setAttachments(array $attachments): Message
    {
        $this->attachments = $attachments;
        return $this;
    }

    /**
     * Attaches this file to the message (sent to every recipient).
     * You can specify a different file name and force the file type if you need.
     * To attach a file to one recipient only, see Recipient::addAttachment().
     *
     * @param string $filePath      Path of the file.
     * @param string|null $fileName Name shown to the recipients (default: name of the file).
     * @param string|null $fileType MIME type (default: detected).
     * @return $this
     * @throws Exception when the file doesn't exist or its type can't be detected
     */
    public function addAttachment(string $filePath, ?string $fileName = null, ?string $fileType = null): Message
    {
        $this->attachments[] = new Attachment($filePath, $fileName, $fileType);
        return $this;
    }

    /**
     * @deprecated 1.2.0 Misspelled, use addAttachment().
     * @return $this
     * @throws Exception
     */
    public function addAtachement(string $filePath, ?string $fileName = null, ?string $fileType = null): Message
    {
        return $this->addAttachment($filePath, $fileName, $fileType);
    }

    /**
     * Get the list of custom headers
     *
     * @return array<int, Header>
     */
    public function getCustomHeaders(): array
    {
        return $this->customHeaders;
    }

    /**
     * Set the list of "Header"s objects as custom headers.
     *
     * @param array<int, Header> $customHeaders
     * @return $this
     */
    public function setCustomHeaders(array $customHeaders): Message
    {
        $this->customHeaders = $customHeaders;
        return $this;
    }

    /**
     * Adds a custom header to the message.
     * When tracking is enabled, the API adds the List-Unsubscribe and List-Unsubscribe-Post
     * (one-click unsubscribe) headers; if you add your own List-Unsubscribe header, none of
     * them is added and the one-click POST is up to you.
     *
     * @param string $name  Header name (e.g. "X-My-Reference").
     * @param string $value Header value.
     * @return $this
     */
    public function addCustomHeader(string $name, string $value): Message
    {
        $h = new Header();
        $h->setName($name);
        $h->setValue($value);
        $this->customHeaders[] = $h;
        return $this;
    }

    /**
     * Get the message format (MESSAGE_FORMAT_HTML or MESSAGE_FORMAT_TXT).
     */
    public function getFormat(): string
    {
        return $this->format;
    }

    /**
     * Set the message format: MESSAGE_FORMAT_HTML (default) or MESSAGE_FORMAT_TXT.
     *
     * @return $this
     * @throws Exception when the format is invalid
     */
    public function setFormat(string $format): Message
    {
        if (($format != self::MESSAGE_FORMAT_HTML) && ($format != self::MESSAGE_FORMAT_TXT)) {
            throw new Exception("Invalid format.");
        }
        $this->format = $format;
        return $this;
    }

    /**
     * Get the HTML content of the message.
     */
    public function getHtmlMessage(): string
    {
        return $this->htmlMessage;
    }

    /**
     * Set the HTML content of the message. See the class description for the special links
     * (#UNSUB#, #UNSUBALL#, #TRCKCONSENT#) and the data-notrack attribute.
     *
     * @return $this
     */
    public function setHtmlMessage(string $htmlMessage): Message
    {
        $this->htmlMessage = $htmlMessage;
        return $this;
    }

    /**
     * Get the list of inline attachments.
     *
     * @return array<int, InlineAttachment>
     */
    public function getInlineAttachments(): array
    {
        return $this->inlineAttachments;
    }

    /**
     * Set these "InlineAttachment"s objects as the message inline attachments.
     *
     * @param array<int, InlineAttachment> $inlineAttachments
     * @return $this
     */
    public function setInlineAttachments(array $inlineAttachments): Message
    {
        $this->inlineAttachments = $inlineAttachments;
        return $this;
    }

    /**
     * Embeds a file (usually an image) in the message, to reference it in the HTML with src="cid:...".
     *
     * @param string $filePath      Path of the file.
     * @param string|null $cid      Content ID (default: a unique ID; read it with getCID() on the returned list).
     * @param string|null $fileName Name of the file (default: name of the file).
     * @param string|null $fileType MIME type (default: detected).
     * @return $this
     * @throws Exception when the file doesn't exist or its type can't be detected
     */
    public function addInlineAttachment(string $filePath, ?string $cid = null, ?string $fileName = null, ?string $fileType = null): Message
    {
        $this->inlineAttachments[] = new InlineAttachment($filePath, $fileName, $fileType, $cid);
        return $this;
    }

    /**
     * Get the sender email address.
     */
    public function getSender(): string
    {
        return $this->sender;
    }

    /**
     * Set the sender email address.
     * The address must be a validated sender of your account (see SendersAPI) or belong to
     * an authenticated domain, otherwise the sending is refused.
     *
     * @return $this
     */
    public function setSender(string $sender): Message
    {
        $this->sender = $sender;
        return $this;
    }

    /**
     * Get the sender name ("" if not set).
     */
    public function getSenderName(): string
    {
        return $this->senderName;
    }

    /**
     * Set the sender name, displayed before the sender address (optional).
     *
     * @return $this
     */
    public function setSenderName(string $senderName): Message
    {
        $this->senderName = $senderName;
        return $this;
    }

    /**
     * Get the message subject.
     */
    public function getSubject(): string
    {
        return $this->subject;
    }

    /**
     * Set the message subject ({{Key}} merge fields are allowed).
     *
     * @return $this
     */
    public function setSubject(string $subject): Message
    {
        $this->subject = $subject;
        return $this;
    }

    /**
     * Get the text content of the message.
     */
    public function getTxtMessage(): string
    {
        return $this->txtMessage;
    }

    /**
     * Set the text content of the message.
     * The text content is used when the format is MESSAGE_FORMAT_TXT, and as the alternative
     * part of an HTML message. If you send HTML without text, the text part is generated from
     * the HTML (better deliverability).
     *
     * @return $this
     */
    public function setTxtMessage(string $txtMessage): Message
    {
        $this->txtMessage = $txtMessage;
        return $this;
    }

    /**
     * Get the list of recipients (as an array of "Recipient"s objects).
     *
     * @return array<int, Recipient>
     */
    public function getRecipients(): array
    {
        return $this->recipients;
    }

    /**
     * Use this array of "Recipient"s objects as recipients.
     *
     * @param array<int, Recipient> $recipients
     * @return $this
     */
    public function setRecipients(array $recipients): Message
    {
        $this->recipients = $recipients;
        return $this;
    }

    /**
     * Add this "Recipient" object as a recipient. Each recipient receives its own email.
     *
     * @return $this
     */
    public function addRecipient(Recipient $recipient): Message
    {
        $this->recipients[] = $recipient;
        return $this;
    }

    /**
     * Add this email as a recipient of the message.
     * "name" allows you to set the name (usually displayed next to the email address).
     *
     * @return $this
     */
    public function addRecipientEmail(string $email, string $name = ""): Message
    {
        $r = new Recipient();
        $r->setEmail($email);
        $r->setName($name);
        $this->recipients[] = $r;
        return $this;
    }

    /**
     * ID of the contact list the message is sent to (null when sent to named recipients).
     */
    public function getListId(): ?int
    {
        return $this->listId;
    }

    /**
     * Template of the display name of the contacts of the list ("" = address only).
     */
    public function getListNameTemplate(): string
    {
        return $this->listNameTemplate;
    }

    /**
     * Sends the message to a contact list managed in OxiMailing (see ListsAPI) instead of
     * named recipients. A message has either named recipients or a list: never both.
     * The tracking consent of each contact is read from the list ("trackingConsent" field).
     *
     * @param int|null $listId       ID of the list (null to go back to named recipients).
     * @param string $nameTemplate   Template of the display name of each contact, built from the
     *                               fields of the list, e.g. "{{FirstName}} {{LastName}}".
     *                               "" (default): the address only.
     * @return $this
     */
    public function setList(?int $listId, string $nameTemplate = ""): Message
    {
        $this->listId = $listId;
        $this->listNameTemplate = $nameTemplate;
        return $this;
    }

    /**
     * Are duplicates allowed in the message ?
     */
    public function isAllowDuplicates(): bool
    {
        return $this->allowDuplicates;
    }

    /**
     * Set it to true to allow duplicates (by default, an address appearing twice receives one email).
     *
     * @return $this
     */
    public function setAllowDuplicates(bool $allowDuplicates): Message
    {
        $this->allowDuplicates = $allowDuplicates;
        return $this;
    }

    /**
     * Get the campaign name.
     */
    public function getCampaignName(): string
    {
        return $this->campaignName;
    }

    /**
     * Set the campaign name, to group your sendings: sendings of the same campaign made less
     * than one hour apart share one SendingId (see setNewSending()) and one tracking report.
     *
     * @return $this
     */
    public function setCampaignName(string $campaignName): Message
    {
        $this->campaignName = $campaignName;
        return $this;
    }

    /**
     * True if this call must get its own SendingId (see setNewSending()).
     */
    public function isNewSending(): bool
    {
        return $this->newSending;
    }

    /**
     * Forces a new SendingId for this call while keeping the same campaign name: this is how
     * a campaign is split into several sendings that all report under one tracking campaign.
     * By default (false), two sendings with the same campaign name made less than one hour
     * apart are merged under one SendingId.
     *
     * @return $this
     */
    public function setNewSending(bool $newSending): Message
    {
        $this->newSending = $newSending;
        return $this;
    }

    /**
     * Get the scheduled date and time (null = immediate sending).
     */
    public function getScheduledDateTime(): ?DateTime
    {
        return $this->scheduledDateTime;
    }

    /**
     * Schedules the sending: date and time at least 5 minutes in the future (null = send now).
     * See SendAPI::getScheduled() and SendAPI::deleteScheduled().
     *
     * @return $this
     */
    public function setScheduledDateTime(?DateTime $scheduledDateTime): Message
    {
        $this->scheduledDateTime = $scheduledDateTime;
        return $this;
    }

    /**
     * Get the tracking account used to track emails ("" = default account).
     */
    public function getTrackingLogin(): string
    {
        return $this->trackingLogin;
    }

    /**
     * Set the tracking account (its ID, see TrackingAccountsAPI) used to track the emails
     * and whose unsubscribe list filters the recipients. "" (default): the default account.
     *
     * @return $this
     */
    public function setTrackingLogin(string $trackingLogin): Message
    {
        $this->trackingLogin = $trackingLogin;
        return $this;
    }

    /**
     * Get the list of CC
     *
     * @return array<int, string>
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * Set these addresses as CC (3 at most). Each CC receives a copy of every email of the sending.
     *
     * @param array<int, string> $cc
     * @return $this
     */
    public function setCc(array $cc): Message
    {
        $this->cc = $cc;
        return $this;
    }

    /**
     * Add this address to CC (3 at most). It receives a copy of every email of the sending.
     *
     * @return $this
     */
    public function addCc(string $cc): Message
    {
        $this->cc[] = $cc;
        return $this;
    }

    /**
     * Get the list of Reply-To
     *
     * @return array<int, string>
     */
    public function getReplyTo(): array
    {
        return $this->replyTo;
    }

    /**
     * Set these addresses as Reply-To (an address on the domain of the sender is recommended).
     *
     * @param array<int, string> $replyTo
     * @return $this
     */
    public function setReplyTo(array $replyTo): Message
    {
        $this->replyTo = $replyTo;
        return $this;
    }

    /**
     * Add this address to the Reply-To.
     *
     * @return $this
     */
    public function addReplyTo(string $replyTo): Message
    {
        $this->replyTo[] = $replyTo;
        return $this;
    }

    /**
     * Get the list of BCC
     *
     * @return array<int, string>
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    /**
     * Set these addresses as BCC (3 at most). Each BCC receives a copy of every email of the sending.
     *
     * @param array<int, string> $bcc
     * @return $this
     */
    public function setBcc(array $bcc): Message
    {
        $this->bcc = $bcc;
        return $this;
    }

    /**
     * Add this address to BCC (3 at most). It receives a copy of every email of the sending.
     *
     * @return $this
     */
    public function addBcc(string $bcc): Message
    {
        $this->bcc[] = $bcc;
        return $this;
    }

    /**
     * True if events on the message are tracked.
     */
    public function isTrackEmails(): bool
    {
        return $this->trackEmails;
    }

    /**
     * Tracks opens, clicks, unsubscriptions and bounces (see TrackingAPI).
     * Open tracking also depends on the consent of each recipient (Recipient::setTrackingConsent()).
     *
     * @return $this
     */
    public function setTrackEmails(bool $trackEmails): Message
    {
        $this->trackEmails = $trackEmails;
        return $this;
    }

    /**
     * Whether the unsubscribe list is applied (null = default of the API: yes).
     */
    public function getUseBlacklist(): ?bool
    {
        return $this->useBlacklist;
    }

    /**
     * Set to false to send to recipients of your unsubscribe list: for individual service
     * messages only (invoices, registration confirmations, password resets), never for
     * marketing messages. Bounces, red lists and the other filters still apply.
     * Reserved to premium accounts (dedicated IP address): other accounts get an HTTP 403.
     * null (default): the option is not sent and the unsubscribe list applies.
     *
     * @return $this
     */
    public function setUseBlacklist(?bool $useBlacklist): Message
    {
        $this->useBlacklist = $useBlacklist;
        return $this;
    }

    /**
     * URL of your own tracking-consent page ("" = the page of the tracking server).
     */
    public function getTrackingConsentCustomLink(): string
    {
        return $this->trackingConsentCustomLink;
    }

    /**
     * URL of your own page where recipients manage their consent to tracking, used for the
     * #TRCKCONSENT# link of the HTML. It may contain merge fields, e.g.
     * "https://www.example.com/consent?email={{email}}".
     * When set, OxiMailing relies only on the consent you send (Recipient::setTrackingConsent()).
     * When empty (default), the built-in page of the tracking server is used and OxiMailing
     * remembers the choice of each recipient for your next sendings.
     *
     * @return $this
     */
    public function setTrackingConsentCustomLink(string $url): Message
    {
        $this->trackingConsentCustomLink = $url;
        return $this;
    }

    /**
     * JSON representation of the sending expected by POST /send.
     *
     * @return array<string, mixed>
     * @throws Exception when an attachment can't be read
     * @throws OxiMailingException when the message has both named recipients and a list
     * @internal
     */
    public function toApiArray(): array
    {
        // Options
        $options = [];
        if (!empty($this->trackingLogin)) {
            $options["TrackingAccountId"] = $this->trackingLogin;
        }
        if (!empty($this->campaignName)) {
            $options["CampaignName"] = $this->campaignName;
        }
        $options["TrackEmails"] = $this->trackEmails;
        $options["AllowDuplicates"] = $this->allowDuplicates;
        if ($this->newSending) {
            $options["NewSending"] = true;
        }
        if (!is_null($this->useBlacklist)) {
            $options["UseBlacklist"] = $this->useBlacklist;
        }
        if ($this->trackingConsentCustomLink !== "") {
            $options["TrackingConsentCustomLink"] = $this->trackingConsentCustomLink;
        }
        if (!is_null($this->scheduledDateTime)) {
            $options["ScheduledDateTime"] = $this->scheduledDateTime->format(DateTimeInterface::RFC3339);
        }
        if (!empty($this->cc)) {
            $options["CC"] = implode(";", $this->cc);
        }
        if (!empty($this->bcc)) {
            $options["BCC"] = implode(";", $this->bcc);
        }
        $json = ["Options" => $options];

        // Message
        $message = [
            "From" => $this->sender,
            "Format" => $this->format,
            "HTML" => $this->htmlMessage,
            "Text" => $this->txtMessage,
            "Subject" => $this->subject,
        ];
        if ($this->senderName !== "") {
            $message["FromName"] = $this->senderName;
        }
        if (!empty($this->replyTo)) {
            $message["ReplyTo"] = implode(";", $this->replyTo);
        }
        if (!empty($this->customHeaders)) {
            $message["Headers"] = [];
            foreach ($this->customHeaders as $header) {
                $message["Headers"][] = ["Name" => $header->getName(), "Value" => $header->getValue()];
            }
        }
        if (!empty($this->attachments)) {
            $message["Attachments"] = [];
            foreach ($this->attachments as $attachment) {
                $message["Attachments"][] = $attachment->toApiArray();
            }
        }
        if (!empty($this->inlineAttachments)) {
            $message["InlineAttachments"] = [];
            foreach ($this->inlineAttachments as $attachment) {
                $message["InlineAttachments"][] = $attachment->toApiArray();
            }
        }
        $json["Message"] = $message;

        // Recipients: named recipients OR a list
        if (!is_null($this->listId)) {
            if (!empty($this->recipients)) {
                throw new OxiMailingException("A message is sent either to named recipients or to a list, not both.");
            }
            $list = ["ListId" => $this->listId];
            if ($this->listNameTemplate !== "") {
                $list["Name"] = $this->listNameTemplate;
            }
            $json["List"] = $list;
        } else {
            $json["Recipients"] = [];
            foreach ($this->recipients as $recipient) {
                $json["Recipients"][] = $recipient->toApiArray();
            }
        }

        return $json;
    }

    /**
     * Function used to serialize object (json_encode($message) gives the body of POST /send).
     *
     * @return array<string, mixed>
     * @throws Exception
     */
    public function jsonSerialize(): array
    {
        return $this->toApiArray();
    }
}
