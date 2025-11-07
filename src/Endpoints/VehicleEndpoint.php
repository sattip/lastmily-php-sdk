<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Vehicle endpoint handler
 */
class VehicleEndpoint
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
     * List all vehicles
     *
     * @param array $filters
     * @return array
     */
    public function list(array $filters = []): array
    {
        return $this->client->request('GET', '/vehicles', [], $filters);
    }
    
    /**
     * Get vehicle details
     *
     * @param string $vehicleId
     * @return array
     */
    public function get(string $vehicleId): array
    {
        return $this->client->request('GET', '/vehicles', [], ['id' => $vehicleId]);
    }
    
    /**
     * Create a new vehicle
     *
     * @param array $data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/vehicles', $data);
    }
}