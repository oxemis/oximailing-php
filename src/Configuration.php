<?php

declare(strict_types=1);

namespace Oxemis\OxiMailing;

/**
 * Static configuration of the wrapper.
 */
class Configuration
{
    /** Version of this library (also sent in the User-Agent header). */
    public const WRAPPER_VERSION = "1.2.0";

    /** Prefix of the User-Agent header sent with every request. */
    public const USER_AGENT = 'oximailing-php/';

    /** Default base URL of the OxiMailing API. */
    public const MAIN_URL = 'https://api.oximailing.com';

    /** Time zone used by the API for dates without offset and for calendar days. */
    public const API_TIMEZONE = 'Europe/Paris';
}
