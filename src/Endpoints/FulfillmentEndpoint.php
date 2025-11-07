<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Fulfillment endpoint handler
 */
class FulfillmentEndpoint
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
     * Get fulfillment events
     *
     * @param array $filters
     * @return array
     */
    public function getEvents(array $filters = []): array
    {
        return $this->client->request('GET', '/fulfillment-events', [], $filters);
    }
    
    /**
     * Retrieve fulfillment event data
     *
     * @param string $eventId
     * @return array
     */
    public function getEventData(string $eventId): array
    {
        return $this->client->request('GET', '/retrieve-fulfillment-event-data', [], ['event_id' => $eventId]);
    }
    
    /**
     * Get not allowed pickup barcodes
     *
     * @return array
     */
    public function getNotAllowedPickupBarcodes(): array
    {
        return $this->client->request('GET', '/not-allowed-pickup-barcodes');
    }
    
    /**
     * Report fulfillment status
     *
     * @param string $voucherId
     * @param string $status
     * @param array $additionalData
     * @return array
     */
    public function reportStatus(string $voucherId, string $status, array $additionalData = []): array
    {
        $data = array_merge([
            'voucher_id' => $voucherId,
            'status' => $status,
            'timestamp' => time(),
        ], $additionalData);
        
        return $this->client->request('POST', '/fulfillment-url', $data);
    }
    
    /**
     * Process fulfillment webhook
     *
     * @param array $webhookData
     * @return array
     */
    public function processWebhook(array $webhookData): array
    {
        // Process incoming webhook data
        $result = [
            'voucher_id' => $webhookData['voucher_id'] ?? null,
            'status' => $webhookData['status'] ?? null,
            'timestamp' => $webhookData['timestamp'] ?? time(),
            'location' => $webhookData['location'] ?? null,
            'notes' => $webhookData['notes'] ?? null,
            'signature' => $webhookData['signature'] ?? null,
            'photo' => $webhookData['photo'] ?? null,
        ];
        
        // Additional processing based on status
        switch ($result['status']) {
            case 'delivered':
                $result['delivered_at'] = $result['timestamp'];
                $result['delivery_proof'] = [
                    'signature' => $result['signature'],
                    'photo' => $result['photo'],
                    'notes' => $result['notes'],
                ];
                break;
                
            case 'failed':
                $result['failed_at'] = $result['timestamp'];
                $result['failure_reason'] = $webhookData['reason'] ?? 'Unknown';
                break;
                
            case 'returned':
                $result['returned_at'] = $result['timestamp'];
                $result['return_reason'] = $webhookData['reason'] ?? 'Customer request';
                break;
        }
        
        return $result;
    }
    
    /**
     * Get fulfillment status mapping
     *
     * @return array
     */
    public function getStatusMapping(): array
    {
        return [
            'created' => 'Voucher created',
            'assigned' => 'Assigned to driver',
            'picked_up' => 'Picked up from depot',
            'in_transit' => 'In transit',
            'out_for_delivery' => 'Out for delivery',
            'delivered' => 'Delivered successfully',
            'failed' => 'Delivery failed',
            'returned' => 'Returned to depot',
            'cancelled' => 'Cancelled',
            'on_hold' => 'On hold',
        ];
    }
    
    /**
     * Check if status is final
     *
     * @param string $status
     * @return bool
     */
    public function isFinalStatus(string $status): bool
    {
        $finalStatuses = ['delivered', 'returned', 'cancelled'];
        return in_array($status, $finalStatuses);
    }
    
    /**
     * Check if status indicates successful delivery
     *
     * @param string $status
     * @return bool
     */
    public function isSuccessfulDelivery(string $status): bool
    {
        return $status === 'delivered';
    }
}