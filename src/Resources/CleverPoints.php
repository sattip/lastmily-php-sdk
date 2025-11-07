<?php

namespace LastMily\ApiClient\Resources;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * Clever Points Resource
 * 
 * Handles Clever Points (locker) operations
 */
class CleverPoints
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
     * Get list of Clever Points
     * 
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/clever-points', $params);
    }
    
    /**
     * Get Clever Points near a location
     * 
     * @param float $latitude
     * @param float $longitude
     * @param float $radius Radius in meters (default 5000)
     * @param array $filters Additional filters
     * @return array
     * @throws ApiException
     */
    public function getNearby(float $latitude, float $longitude, float $radius = 5000, array $filters = []): array
    {
        $params = array_merge([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radius' => $radius,
        ], $filters);
        
        return $this->list($params);
    }
    
    /**
     * Get Clever Point details
     * 
     * @param string $pointId
     * @return array
     * @throws ApiException
     */
    public function get(string $pointId): array
    {
        return $this->client->request('GET', "/clever-points/{$pointId}");
    }
    
    /**
     * Update Clever Points shipment status
     * 
     * @param array $data Status update data
     * @return array
     * @throws ApiException
     */
    public function updateShipmentStatus(array $data): array
    {
        return $this->client->request('POST', '/clever-points-shipments-status-update', $data);
    }
    
    /**
     * Get Clever Points by postal code
     * 
     * @param string $postalCode
     * @param string $country Country code (default GR)
     * @return array
     * @throws ApiException
     */
    public function getByPostalCode(string $postalCode, string $country = 'GR'): array
    {
        return $this->list([
            'postal_code' => $postalCode,
            'country' => $country,
        ]);
    }
    
    /**
     * Check if a Clever Point has available lockers
     * 
     * @param string $pointId
     * @param string $size Locker size (small, medium, large)
     * @return array
     * @throws ApiException
     */
    public function checkAvailability(string $pointId, string $size = 'medium'): array
    {
        return $this->client->request('GET', "/clever-points/{$pointId}/availability", [
            'size' => $size,
        ]);
    }
    
    /**
     * Reserve a locker
     * 
     * @param string $pointId
     * @param array $data Reservation data
     * @return array
     * @throws ApiException
     */
    public function reserveLocker(string $pointId, array $data): array
    {
        return $this->client->request('POST', "/clever-points/{$pointId}/reserve", $data);
    }
    
    /**
     * Cancel locker reservation
     * 
     * @param string $pointId
     * @param string $reservationId
     * @return array
     * @throws ApiException
     */
    public function cancelReservation(string $pointId, string $reservationId): array
    {
        return $this->client->request('DELETE', "/clever-points/{$pointId}/reservations/{$reservationId}");
    }
    
    /**
     * Format Clever Point for display
     * 
     * @param array $cleverPoint
     * @return array
     */
    public function formatForDisplay(array $cleverPoint): array
    {
        return [
            'id' => $cleverPoint['id'] ?? '',
            'name' => $cleverPoint['name'] ?? '',
            'address' => $cleverPoint['address'] ?? '',
            'postal_code' => $cleverPoint['postal_code'] ?? '',
            'city' => $cleverPoint['city'] ?? '',
            'country' => $cleverPoint['country'] ?? '',
            'latitude' => $cleverPoint['latitude'] ?? 0,
            'longitude' => $cleverPoint['longitude'] ?? 0,
            'distance' => $cleverPoint['distance'] ?? null,
            'available_24_7' => $cleverPoint['available_24_7'] ?? true,
            'locker_sizes' => $cleverPoint['locker_sizes'] ?? ['small', 'medium', 'large'],
            'available_lockers' => $cleverPoint['available_lockers'] ?? 0,
            'type' => 'locker',
            'image_url' => $cleverPoint['image_url'] ?? '',
            'instructions' => $cleverPoint['instructions'] ?? '',
            'indoor' => $cleverPoint['indoor'] ?? false,
            'wheelchair_accessible' => $cleverPoint['wheelchair_accessible'] ?? false,
        ];
    }
}