<?php

namespace LastMily\ApiClient\Resources;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * PUDO Points Resource
 * 
 * Handles PUDO (Pick Up Drop Off) points operations
 */
class PudoPoints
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
     * Get list of PUDO points
     * 
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/pudo-points', $params);
    }
    
    /**
     * Get PUDO points near a location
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
     * Get PUDO points by postal code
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
     * Get PUDO point details
     * 
     * @param string $pudoId
     * @return array
     * @throws ApiException
     */
    public function get(string $pudoId): array
    {
        return $this->client->request('GET', "/pudo-points/{$pudoId}");
    }
    
    /**
     * Search PUDO points
     * 
     * @param string $query Search query
     * @param array $filters Additional filters
     * @return array
     * @throws ApiException
     */
    public function search(string $query, array $filters = []): array
    {
        $params = array_merge([
            'q' => $query,
        ], $filters);
        
        return $this->list($params);
    }
    
    /**
     * Get PUDO points with specific services
     * 
     * @param array $services Array of required services
     * @param array $location Location parameters (lat, lng, radius)
     * @return array
     * @throws ApiException
     */
    public function getWithServices(array $services, array $location = []): array
    {
        $params = array_merge([
            'services' => implode(',', $services),
        ], $location);
        
        return $this->list($params);
    }
    
    /**
     * Get PUDO point availability
     * 
     * @param string $pudoId
     * @param string $date Date in Y-m-d format
     * @return array
     * @throws ApiException
     */
    public function getAvailability(string $pudoId, string $date = null): array
    {
        $params = [];
        if ($date) {
            $params['date'] = $date;
        }
        
        return $this->client->request('GET', "/pudo-points/{$pudoId}/availability", $params);
    }
    
    /**
     * Update PUDO shipment status
     * 
     * @param string $shipmentId
     * @param string $status
     * @param array $data Additional data
     * @return array
     * @throws ApiException
     */
    public function updateShipmentStatus(string $shipmentId, string $status, array $data = []): array
    {
        $payload = array_merge([
            'shipment_id' => $shipmentId,
            'status' => $status,
        ], $data);
        
        return $this->client->request('POST', '/pudo-shipments-status-update', $payload);
    }
    
    /**
     * Get expired PUDO shipments
     * 
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function getExpiredShipments(array $params = []): array
    {
        return $this->client->request('GET', '/pudo-shipments-expire', $params);
    }
    
    /**
     * Format PUDO point for display
     * 
     * @param array $pudoPoint
     * @return array
     */
    public function formatForDisplay(array $pudoPoint): array
    {
        return [
            'id' => $pudoPoint['id'] ?? '',
            'name' => $pudoPoint['name'] ?? '',
            'address' => $pudoPoint['address'] ?? '',
            'postal_code' => $pudoPoint['postal_code'] ?? '',
            'city' => $pudoPoint['city'] ?? '',
            'country' => $pudoPoint['country'] ?? '',
            'latitude' => $pudoPoint['latitude'] ?? 0,
            'longitude' => $pudoPoint['longitude'] ?? 0,
            'distance' => $pudoPoint['distance'] ?? null,
            'opening_hours' => $pudoPoint['opening_hours'] ?? [],
            'services' => $pudoPoint['services'] ?? [],
            'type' => $pudoPoint['type'] ?? 'pudo',
            'image_url' => $pudoPoint['image_url'] ?? '',
            'phone' => $pudoPoint['phone'] ?? '',
            'email' => $pudoPoint['email'] ?? '',
            'parking_available' => $pudoPoint['parking_available'] ?? false,
            'wheelchair_accessible' => $pudoPoint['wheelchair_accessible'] ?? false,
            'cod_available' => in_array('cod', $pudoPoint['services'] ?? []),
            'locker' => $pudoPoint['type'] === 'locker',
        ];
    }
}