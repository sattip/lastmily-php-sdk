<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Route endpoint handler
 */
class RouteEndpoint
{
    /**
     * @var Client
     */
    private $client;
    
    /**
     * Constructor
     *
     * @param Client $client
     */
    public function __construct(Client $client)
    {
        $this->client = $client;
    }
    
    /**
     * Get route settings
     *
     * @param array $filters
     * @return array
     */
    public function getSettings(array $filters = []): array
    {
        return $this->client->request('GET', '/route-settings', [], $filters);
    }
    
    /**
     * Report route information via webhook
     *
     * @param array $routeData
     * @return array
     */
    public function reportRouteInfo(array $routeData): array
    {
        return $this->client->request('POST', '/webhook-route-info-url', $routeData);
    }
}