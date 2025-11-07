<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Depot endpoint handler
 */
class DepotEndpoint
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
     * List all depots
     *
     * @param array $filters
     * @return array
     */
    public function list(array $filters = []): array
    {
        return $this->client->request('GET', '/depots', [], $filters);
    }
    
    /**
     * Get depot details
     *
     * @param string $depotId
     * @return array
     */
    public function get(string $depotId): array
    {
        return $this->client->request('GET', '/depots', [], ['id' => $depotId]);
    }
    
    /**
     * Create a new depot
     *
     * @param array $data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/depots', $data);
    }
    
    /**
     * Get nearest depot to coordinates
     *
     * @param float $latitude
     * @param float $longitude
     * @return array|null
     */
    public function getNearest(float $latitude, float $longitude): ?array
    {
        $depots = $this->list();
        
        if (empty($depots)) {
            return null;
        }
        
        $nearest = null;
        $minDistance = PHP_FLOAT_MAX;
        
        foreach ($depots as $depot) {
            if (!isset($depot['latitude']) || !isset($depot['longitude'])) {
                continue;
            }
            
            $distance = $this->calculateDistance(
                $latitude,
                $longitude,
                $depot['latitude'],
                $depot['longitude']
            );
            
            if ($distance < $minDistance) {
                $minDistance = $distance;
                $nearest = $depot;
                $nearest['distance'] = $distance;
            }
        }
        
        return $nearest;
    }
    
    /**
     * Calculate distance between two points
     *
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float Distance in meters
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // Earth radius in meters
        
        $latDiff = deg2rad($lat2 - $lat1);
        $lonDiff = deg2rad($lon2 - $lon1);
        
        $a = sin($latDiff / 2) * sin($latDiff / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($lonDiff / 2) * sin($lonDiff / 2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        
        return $earthRadius * $c;
    }
}