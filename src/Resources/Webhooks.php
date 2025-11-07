<?php

namespace LastMily\ApiClient\Resources;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Auth\Authenticator;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * Webhooks Resource
 * 
 * Handles webhook configuration and validation
 */
class Webhooks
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
     * Constructor
     * 
     * @param Client $client
     * @param Authenticator $authenticator
     */
    public function __construct(Client $client, Authenticator $authenticator = null)
    {
        $this->client = $client;
        $this->authenticator = $authenticator;
    }
    
    /**
     * Configure webhook endpoints
     * 
     * @param array $config Webhook configuration
     * @return array
     * @throws ApiException
     */
    public function configure(array $config): array
    {
        return $this->client->request('POST', '/webhooks/configure', $config);
    }
    
    /**
     * Get webhook configuration
     * 
     * @return array
     * @throws ApiException
     */
    public function getConfiguration(): array
    {
        return $this->client->request('GET', '/webhooks/configuration');
    }
    
    /**
     * Update webhook configuration
     * 
     * @param array $config
     * @return array
     * @throws ApiException
     */
    public function updateConfiguration(array $config): array
    {
        return $this->client->request('PUT', '/webhooks/configuration', $config);
    }
    
    /**
     * Test webhook endpoint
     * 
     * @param string $type Webhook type (fulfillment, route_info, etc.)
     * @return array
     * @throws ApiException
     */
    public function test(string $type): array
    {
        return $this->client->request('POST', '/webhooks/test', [
            'type' => $type,
        ]);
    }
    
    /**
     * Validate webhook signature
     * 
     * @param array $headers Request headers
     * @param string $body Request body
     * @return bool
     */
    public function validateSignature(array $headers, string $body): bool
    {
        if (!$this->authenticator) {
            throw new ApiException('Authenticator not provided for signature validation');
        }
        
        $signature = $headers['x-sign'] ?? $headers['X-Sign'] ?? '';
        $timestamp = $headers['x-time'] ?? $headers['X-Time'] ?? '';
        
        if (empty($signature) || empty($timestamp)) {
            return false;
        }
        
        // Check if timestamp is not too old (e.g., within 5 minutes)
        $currentTime = time();
        $requestTime = (int) $timestamp;
        if (abs($currentTime - $requestTime) > 300) {
            return false;
        }
        
        return $this->authenticator->verifySignature($signature, $timestamp, $body);
    }
    
    /**
     * Process fulfillment webhook
     * 
     * @param array $data Webhook payload
     * @return array Processed data
     */
    public function processFulfillmentWebhook(array $data): array
    {
        return [
            'voucher_id' => $data['voucher_id'] ?? null,
            'external_id' => $data['external_id'] ?? null,
            'status' => $data['status'] ?? null,
            'status_code' => $data['status_code'] ?? null,
            'status_description' => $data['status_description'] ?? null,
            'timestamp' => $data['timestamp'] ?? null,
            'location' => $data['location'] ?? null,
            'signature' => $data['signature'] ?? null,
            'pod_image' => $data['pod_image'] ?? null,
            'notes' => $data['notes'] ?? null,
            'events' => $data['events'] ?? [],
        ];
    }
    
    /**
     * Process route info webhook
     * 
     * @param array $data Webhook payload
     * @return array Processed data
     */
    public function processRouteInfoWebhook(array $data): array
    {
        return [
            'route_id' => $data['route_id'] ?? null,
            'route_number' => $data['route_number'] ?? null,
            'status' => $data['status'] ?? null,
            'driver' => $data['driver'] ?? null,
            'vehicle' => $data['vehicle'] ?? null,
            'start_time' => $data['start_time'] ?? null,
            'end_time' => $data['end_time'] ?? null,
            'stops' => $data['stops'] ?? [],
            'current_location' => $data['current_location'] ?? null,
            'progress' => $data['progress'] ?? null,
        ];
    }
    
    /**
     * Get webhook event logs
     * 
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function getEventLogs(array $params = []): array
    {
        return $this->client->request('GET', '/webhooks/events', $params);
    }
    
    /**
     * Resend webhook event
     * 
     * @param string $eventId
     * @return array
     * @throws ApiException
     */
    public function resendEvent(string $eventId): array
    {
        return $this->client->request('POST', "/webhooks/events/{$eventId}/resend");
    }
}