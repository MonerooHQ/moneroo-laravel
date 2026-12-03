<?php

namespace Moneroo\Laravel;

final class Config
{
    /**
     * The version of the package.
     */
    public const VERSION = '0.3.0'; // x-release-please-version

    /**
     * The base URL of the API.
     */
    public const BASE_URL = 'https://api.moneroo.io/v1';

    /**
     * The timeout of the API request.
     */
    public const TIMEOUT = 30;
}
