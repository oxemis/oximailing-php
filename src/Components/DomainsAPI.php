<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\Domain;
use Oxemis\OxiMailing\Objects\DomainSpfCheck;
use Oxemis\OxiMailing\Objects\ReservedDomain;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Domains of your account: authentication (SPF, DKIM, DMARC), customization of the tracking
 * links, SPF checks, and domains reserved through OxiMailing.
 *
 * @see https://api.oximailing.com/doc/#/domains
 */
class DomainsAPI extends Component
{
    public const LANGUAGE_EN = "en";
    public const LANGUAGE_FR = "fr";

    /** Tracking links on a subdomain of yours, with a CNAME record (HTTPS managed by OxiMailing). */
    public const TRACKING_METHOD_DNS = "dns";
    /** Tracking links served by redirection scripts uploaded on your website. */
    public const TRACKING_METHOD_FILES = "files";

    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Gets the domains of your account (fully authenticated or not).
     *
     * @param string|null $lng Language of the authentication guides (Domain::getDocumentation()):
     *                         LANGUAGE_EN (default of the API) or LANGUAGE_FR.
     * @return array<int, Domain>|null List of domains, or null if none.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/get_domains
     */
    public function getDomains(?string $lng = null): ?array
    {
        $json = $this->call("GET", "/domains", ["lng" => $lng])->json();
        if (is_null($json)) {
            return null;
        }
        $list = [];
        foreach (Data::listOf($json) as $domain) {
            $list[] = Domain::fromData($domain);
        }
        return empty($list) ? null : $list;
    }

    /**
     * Gets one domain of your account.
     *
     * @param string $domain   The domain (e.g. "example.com").
     * @param string|null $lng Language of the authentication guide: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return Domain|null The domain, or null if it is not on your account.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/get_domains
     */
    public function getDomain(string $domain, ?string $lng = null): ?Domain
    {
        $json = $this->call("GET", "/domains", ["domain" => $domain, "lng" => $lng])->json();
        if (is_null($json)) {
            return null;
        }
        $data = Data::of($json);
        // Tolerates an array of one domain
        if (array_is_list($data->toArray())) {
            $list = Data::listOf($json);
            return empty($list) ? null : Domain::fromData($list[0]);
        }
        return Domain::fromData($data);
    }

    /**
     * Adds a domain to your account and starts its authentication. Call getDomain() then to get
     * the authentication guide. Generic domains (gmail.com...) can't be added: you must own the
     * domain or be its technical contact.
     *
     * @param string $domain   The domain to add.
     * @param string|null $lng Language of the authentication guide: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return bool True if OK.
     * @throws OxiMailingException (400 with the reason when the domain can't be added)
     * @see https://api.oximailing.com/doc/#/domains/post_domains
     */
    public function addDomain(string $domain, ?string $lng = null): bool
    {
        $this->call("POST", "/domains", ["domain" => $domain, "lng" => $lng]);
        return true;
    }

    /**
     * Removes a domain from your account.
     *
     * @param string $domain The domain to remove.
     * @return bool True if OK.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/delete_domains
     */
    public function deleteDomain(string $domain): bool
    {
        $this->call("DELETE", "/domains", ["domain" => $domain]);
        return true;
    }

    /**
     * Runs the authentication tests of a domain again (after a change of your DNS records;
     * DNS caches may delay the result).
     *
     * @param string $domain The domain to refresh.
     * @return bool True if OK.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/get_domains_refresh
     */
    public function refreshDomain(string $domain): bool
    {
        $this->call("GET", "/domains/refresh", ["domain" => $domain]);
        return true;
    }

    /**
     * Customizes the tracking links of a domain with the dns method: create a CNAME record
     * [subdomain].[domain] pointing to the server given by
     * Domain::getAuthDetail()["TRCK"]["TRCK_dns_redirectto"]. HTTPS is enabled by OxiMailing
     * within minutes once the CNAME is in place. The CNAME must point directly to our server
     * (no proxy such as Cloudflare when your website sends HSTS with includeSubDomains).
     *
     * Until the customization is valid, your emails use the default tracking links.
     *
     * @param string $domain    The domain (e.g. "example.com").
     * @param string $subdomain Subdomain of the tracking links (e.g. "stats" for stats.example.com).
     * @param string|null $lng  Language of the error messages: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return bool True if OK.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/put_domains_tracking
     */
    public function setTrackingByDns(string $domain, string $subdomain, ?string $lng = null): bool
    {
        $this->callWithJson("PUT", "/domains/tracking", [
            "method" => self::TRACKING_METHOD_DNS,
            "subdomain" => $subdomain,
        ], ["domain" => $domain, "lng" => $lng]);
        return true;
    }

    /**
     * Customizes the tracking links of a domain with the files method: upload the redirection
     * scripts (Domain::getAuthDetail()["TRCK"]["TRCK_files_archives"]) on your website, at the
     * paths of your choice.
     *
     * @param string $domain    The domain (e.g. "example.com").
     * @param string $openPath  Path of the opens script, starting with "/" (e.g. "/o.php").
     * @param string $clickPath Path of the clicks script (e.g. "/c.php").
     * @param string $unsubPath Path of the unsubscriptions script (e.g. "/d.php").
     * @param bool $https       True if your website is served over HTTPS.
     * @param string $subdomain Optional subdomain of your website (e.g. "www").
     * @param string|null $lng  Language of the error messages: LANGUAGE_EN (default) or LANGUAGE_FR.
     * @return bool True if OK.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/put_domains_tracking
     */
    public function setTrackingByFiles(
        string $domain,
        string $openPath,
        string $clickPath,
        string $unsubPath,
        bool $https = false,
        string $subdomain = "",
        ?string $lng = null
    ): bool {
        $body = [
            "method" => self::TRACKING_METHOD_FILES,
            "https" => $https,
            "path_open" => $openPath,
            "path_click" => $clickPath,
            "path_unsub" => $unsubPath,
        ];
        if ($subdomain !== "") {
            $body["subdomain"] = $subdomain;
        }
        $this->callWithJson("PUT", "/domains/tracking", $body, ["domain" => $domain, "lng" => $lng]);
        return true;
    }

    /**
     * Checks the SPF record of your domains for OxiMailing (valid and including OxiMailing).
     *
     * @param string|null $domain One of your domains, or null to check all of them.
     * @return list<DomainSpfCheck>
     * @throws OxiMailingException (400 when the domain is not on your account)
     * @see https://api.oximailing.com/doc/#/domains/get_domains_checkspf
     */
    public function checkSpf(?string $domain = null): array
    {
        $data = Data::of($this->call("GET", "/domains/checkspf", ["domain" => $domain])->json());
        // Answer grouped by result: {"OK": {"example.com": {...}}, "KO": {...}}
        $result = [];
        foreach ($data->toArray() as $group) {
            if (!is_array($group)) {
                continue;
            }
            foreach ($group as $domainName => $check) {
                $values = Data::of($check)->toArray();
                $values["Domain"] = (string)$domainName;
                $result[] = DomainSpfCheck::fromArray($values);
            }
        }
        return $result;
    }

    /**
     * Gets the domains you reserved (bought) through OxiMailing.
     *
     * @return array<int, ReservedDomain>|null The list of reserved domains, or null if none.
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/domains/get_domains_reserved
     */
    public function getReservedDomains(): ?array
    {
        $json = $this->call("GET", "/domains/reserved")->json();
        if (is_null($json)) {
            return null;
        }
        $list = [];
        foreach (Data::listOf($json) as $domain) {
            $list[] = ReservedDomain::fromData($domain);
        }
        return empty($list) ? null : $list;
    }
}
