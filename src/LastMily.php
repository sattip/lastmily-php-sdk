<?php

namespace LastMily\ApiClient;

use LastMily\ApiClient\Auth\Authenticator;
use LastMily\ApiClient\Resources\Vouchers;
use LastMily\ApiClient\Resources\PudoPoints;
use LastMily\ApiClient\Resources\CleverPoints;
use LastMily\ApiClient\Resources\Projects;
use LastMily\ApiClient\Resources\Webhooks;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * LastMily API Client
 * 
 * Main entry point for the LastMily API
 */
class LastMily
{
    /**
     * @var Client
     */
    private $client;
    
    /**
     * @var Authenticator
     */
    private $authenticator;
    
    /**
     * @var Vouchers
     */
    public $vouchers;
    
    /**
     * @var PudoPoints
     */
    public $pudoPoints;
    
    /**
     * @var CleverPoints
     */
    public $cleverPoints;
    
    /**
     * @var Projects
     */
    public $projects;
    
    /**
     * @var Webhooks
     */
    public $webhooks;
    
    /**
     * Constructor
     * 
     * @param string $clientId Your LastMily Client ID
     * @param string $clientSecret Your LastMily Client Secret
     * @param array $options Additional options
     */
    public function __construct(string $clientId, string $clientSecret, array $options = [])
    {
        $this->authenticator = new Authenticator($clientId, $clientSecret);
        $this->client = new Client($clientId, $clientSecret, $options);
        
        // Initialize resources
        $this->vouchers = new Vouchers($this->client);
        $this->pudoPoints = new PudoPoints($this->client);
        $this->cleverPoints = new CleverPoints($this->client);
        $this->projects = new Projects($this->client);
        $this->webhooks = new Webhooks($this->client, $this->authenticator);
    }
    
    /**
     * Create a shipment (voucher) with simplified parameters
     * 
     * @param array $params Shipment parameters
     * @return array
     * @throws ApiException
     */
    public function createShipment(array $params): array
    {
        return $this->vouchers->createFull($params);
    }
    
    /**
     * Track a shipment by voucher ID
     * 
     * @param string $voucherId
     * @return array
     * @throws ApiException
     */
    public function trackShipment(string $voucherId): array
    {
        return $this->vouchers->get($voucherId);
    }
    
    /**
     * Get nearby pickup points (PUDO + Clever Points)
     * 
     * @param float $latitude
     * @param float $longitude
     * @param float $radius
     * @param bool $includeLockers
     * @return array
     * @throws ApiException
     */
    public function getNearbyPickupPoints(float $latitude, float $longitude, float $radius = 5000, bool $includeLockers = true): array
    {
        $points = [];
        
        // Get PUDO points
        $pudoPoints = $this->pudoPoints->getNearby($latitude, $longitude, $radius);
        foreach ($pudoPoints as $point) {
            $points[] = $this->pudoPoints->formatForDisplay($point);
        }
        
        // Get Clever Points (lockers) if requested
        if ($includeLockers) {
            $cleverPoints = $this->cleverPoints->getNearby($latitude, $longitude, $radius);
            foreach ($cleverPoints as $point) {
                $points[] = $this->cleverPoints->formatForDisplay($point);
            }
        }
        
        // Sort by distance if available
        usort($points, function($a, $b) {
            $distA = $a['distance'] ?? PHP_INT_MAX;
            $distB = $b['distance'] ?? PHP_INT_MAX;
            return $distA <=> $distB;
        });
        
        return $points;
    }
    
    /**
     * Calculate shipping price
     * 
     * @param array $params Price calculation parameters
     * @return array
     * @throws ApiException
     */
    public function calculatePrice(array $params): array
    {
        return $this->vouchers->calculatePrice($params);
    }
    
    /**
     * Get printable voucher (label)
     * 
     * @param string $voucherId
     * @param string $format Format (pdf, zpl, png)
     * @return array
     * @throws ApiException
     */
    public function getLabel(string $voucherId, string $format = 'pdf'): array
    {
        return $this->vouchers->getPrintable($voucherId, $format);
    }
    
    /**
     * Cancel a shipment
     * 
     * @param string $voucherId
     * @return array
     * @throws ApiException
     */
    public function cancelShipment(string $voucherId): array
    {
        return $this->vouchers->delete($voucherId);
    }
    
    /**
     * Validate webhook request
     * 
     * @param array $headers Request headers
     * @param string $body Request body
     * @return bool
     */
    public function validateWebhook(array $headers, string $body): bool
    {
        return $this->webhooks->validateSignature($headers, $body);
    }
    
    /**
     * Process webhook payload
     * 
     * @param string $type Webhook type (fulfillment, route_info)
     * @param array $data Webhook payload
     * @return array
     */
    public function processWebhook(string $type, array $data): array
    {
        switch ($type) {
            case 'fulfillment':
                return $this->webhooks->processFulfillmentWebhook($data);
            case 'route_info':
                return $this->webhooks->processRouteInfoWebhook($data);
            default:
                return $data;
        }
    }
    
    /**
     * Get the client instance for direct API calls
     * 
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }
    
    /**
     * Set debug mode
     * 
     * @param bool $debug
     */
    public function setDebug(bool $debug): void
    {
        $this->client->setDebug($debug);
    }
    
    /**
     * Quick test of API connection
     * 
     * @return bool
     */
    public function testConnection(): bool
    {
        try {
            $this->projects->list(['limit' => 1]);
            return true;
        } catch (ApiException $e) {
            return false;
        }
    }
}