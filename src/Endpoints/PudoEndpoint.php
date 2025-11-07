<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * PUDO (Pick Up Drop Off) Points endpoint handler
 */
class PudoEndpoint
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
     * Get PUDO points near a location
     *
     * @param float $latitude
     * @param float $longitude
     * @param array $options Additional options (radius, limit, type, etc.)
     * @return array
     */
    public function getNearby(float $latitude, float $longitude, array $options = []): array
    {
        $query = array_merge([
            'lat' => $latitude,
            'lng' => $longitude,
            'radius' => $options['radius'] ?? 5000, // Default 5km radius
            'limit' => $options['limit'] ?? 20,
        ], $options);
        
        return $this->client->request('GET', '/pudo-points', [], $query);
    }
    
    /**
     * Get PUDO points by address
     *
     * @param string $address
     * @param array $options
     * @return array
     */
    public function getByAddress(string $address, array $options = []): array
    {
        $query = array_merge([
            'address' => $address,
            'radius' => $options['radius'] ?? 5000,
            'limit' => $options['limit'] ?? 20,
        ], $options);
        
        return $this->client->request('GET', '/pudo-points', [], $query);
    }
    
    /**
     * Get specific PUDO point details
     *
     * @param string $pudoId
     * @return array
     */
    public function get(string $pudoId): array
    {
        return $this->client->request('GET', '/pudo-points', [], ['id' => $pudoId]);
    }
    
    /**
     * Get Clever Points (special PUDO network)
     *
     * @param array $filters
     * @return array
     */
    public function getCleverPoints(array $filters = []): array
    {
        return $this->client->request('GET', '/clever-points', [], $filters);
    }
    
    /**
     * Update Clever Points shipment status
     *
     * @param string $shipmentId
     * @param string $status
     * @param array $additionalData
     * @return array
     */
    public function updateCleverPointsStatus(string $shipmentId, string $status, array $additionalData = []): array
    {
        $data = array_merge([
            'shipment_id' => $shipmentId,
            'status' => $status,
        ], $additionalData);
        
        return $this->client->request('POST', '/clever-points-shipments-status-update', $data);
    }
    
    /**
     * Mark PUDO shipments as expired
     *
     * @param array $shipmentIds
     * @return array
     */
    public function markShipmentsExpired(array $shipmentIds): array
    {
        return $this->client->request('POST', '/pudo-shipments-expire', [
            'shipment_ids' => $shipmentIds
        ]);
    }
    
    /**
     * Filter PUDO points by features
     *
     * @param array $pudoPoints
     * @param array $requiredFeatures
     * @return array
     */
    public function filterByFeatures(array $pudoPoints, array $requiredFeatures): array
    {
        return array_filter($pudoPoints, function($point) use ($requiredFeatures) {
            foreach ($requiredFeatures as $feature) {
                if (!$this->hasFeature($point, $feature)) {
                    return false;
                }
            }
            return true;
        });
    }
    
    /**
     * Check if PUDO point has a specific feature
     *
     * @param array $pudoPoint
     * @param string $feature
     * @return bool
     */
    private function hasFeature(array $pudoPoint, string $feature): bool
    {
        $features = $pudoPoint['features'] ?? [];
        
        switch ($feature) {
            case 'cod':
                return in_array('cod', $features) || ($pudoPoint['accepts_cod'] ?? false);
            case 'parking':
                return in_array('parking', $features) || ($pudoPoint['has_parking'] ?? false);
            case 'wheelchair':
                return in_array('wheelchair', $features) || ($pudoPoint['wheelchair_accessible'] ?? false);
            case '24h':
                return in_array('24h', $features) || ($pudoPoint['is_24h'] ?? false);
            case 'locker':
                return ($pudoPoint['type'] ?? '') === 'locker';
            default:
                return in_array($feature, $features);
        }
    }
    
    /**
     * Sort PUDO points by distance
     *
     * @param array $pudoPoints
     * @param float $latitude
     * @param float $longitude
     * @return array
     */
    public function sortByDistance(array $pudoPoints, float $latitude, float $longitude): array
    {
        usort($pudoPoints, function($a, $b) use ($latitude, $longitude) {
            $distanceA = $this->calculateDistance(
                $latitude,
                $longitude,
                $a['latitude'] ?? 0,
                $a['longitude'] ?? 0
            );
            
            $distanceB = $this->calculateDistance(
                $latitude,
                $longitude,
                $b['latitude'] ?? 0,
                $b['longitude'] ?? 0
            );
            
            return $distanceA <=> $distanceB;
        });
        
        return $pudoPoints;
    }
    
    /**
     * Calculate distance between two points (Haversine formula)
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