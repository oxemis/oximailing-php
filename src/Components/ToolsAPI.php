<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing\Components;

use Oxemis\OxiMailing\Internal\Data;
use Oxemis\OxiMailing\Objects\LinkCheck;
use Oxemis\OxiMailing\Objects\SpfCheck;
use Oxemis\OxiMailing\OxiMailingClient;
use Oxemis\OxiMailing\OxiMailingException;

/**
 * Emailing tools.
 *
 * @see https://api.oximailing.com/doc/#/tools
 */
class ToolsAPI extends Component
{
    public function __construct(OxiMailingClient $apiClient)
    {
        parent::__construct($apiClient);
    }

    /**
     * Checks the syntax and the validity of the SPF record of any domain (RFC 7208).
     * To check that one of your domains is prepared for OxiMailing, see DomainsAPI::checkSpf().
     *
     * @param string $domain Domain to analyze (e.g. "example.com").
     * @throws OxiMailingException (400 for an invalid domain)
     * @see https://api.oximailing.com/doc/#/tools/get_tools_checkspf
     */
    public function checkSpf(string $domain): SpfCheck
    {
        return SpfCheck::fromData(Data::of($this->call("GET", "/tools/checkspf", ["domain" => $domain])->json()));
    }

    /**
     * Checks the links of an HTML content: format, and for HTTP(S) links, that they answer.
     * The HTML is posted in the body of the request (no length limit of the URL).
     *
     * @param string $html HTML code to check.
     * @return list<LinkCheck> One entry per link (empty when the HTML has no link).
     * @throws OxiMailingException
     * @see https://api.oximailing.com/doc/#/tools/get_tools_checklinks
     */
    public function checkLinks(string $html): array
    {
        $json = $this->callWithForm("POST", "/tools/checklinks", ["html" => $html])->json();
        $result = [];
        foreach (Data::listOf($json) as $link) {
            $result[] = LinkCheck::fromData($link);
        }
        return $result;
    }
}
