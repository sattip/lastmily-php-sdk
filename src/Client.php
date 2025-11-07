<?php

namespace LastMily\ApiClient;

use LastMily\ApiClient\Auth\Authenticator;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * LastMily API Client
 * 
 * Main client class for interacting with the LastMily External API
 * Extends SimpleClient which uses CURL directly to avoid Guzzle output issues
 */
class Client extends SimpleClient
{
    const PRODUCTION_URL = 'https://apps.lastmily.com/api/external/v1';
    const STAGING_URL = 'https://staging-apps.lastmily.com/api/external/v1';
    
    /**
     * Constructor
     * 
     * @param string $clientId Your LastMily Client ID
     * @param string $clientSecret Your LastMily Client Secret
     * @param array $options Additional options (environment, debug, timeout, etc.)
     */
    public function __construct(string $clientId, string $clientSecret, array $options = [])
    {
        // Call parent constructor to set up SimpleClient
        parent::__construct($clientId, $clientSecret, $options);
    }
    
    // All request functionality is inherited from SimpleClient
    // No need to override since SimpleClient handles everything properly
}