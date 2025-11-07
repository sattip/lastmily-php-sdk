<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Driver endpoint handler
 */
class DriverEndpoint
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
     * List all drivers
     *
     * @param array $filters
     * @return array
     */
    public function list(array $filters = []): array
    {
        return $this->client->request('GET', '/users/drivers', [], $filters);
    }
    
    /**
     * Get driver details
     *
     * @param string $driverId
     * @return array
     */
    public function get(string $driverId): array
    {
        return $this->client->request('GET', '/users/drivers', [], ['id' => $driverId]);
    }
    
    /**
     * Create a new driver
     *
     * @param array $data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/users/drivers', $data);
    }
    
    /**
     * Report driver location
     *
     * @param string $driverId
     * @param float $latitude
     * @param float $longitude
     * @param array $additionalData
     * @return array
     */
    public function reportLocation(string $driverId, float $latitude, float $longitude, array $additionalData = []): array
    {
        $data = array_merge([
            'driver_id' => $driverId,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'timestamp' => time(),
        ], $additionalData);
        
        return $this->client->request('POST', '/drivers-location', $data);
    }
}