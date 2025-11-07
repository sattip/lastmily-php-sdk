<?php

namespace LastMily\ApiClient\Webhook;

use LastMily\ApiClient\Auth\Authenticator;

/**
 * Webhook handler for LastMily API callbacks
 */
class WebhookHandler
{
    /**
     * @var Authenticator
     */
    private $authenticator;
    
    /**
     * @var array
     */
    private $handlers = [];
    
    /**
     * Constructor
     *
     * @param string $clientId
     * @param string $clientSecret
     */
    public function __construct(string $clientId, string $clientSecret)
    {
        $this->authenticator = new Authenticator($clientId, $clientSecret);
    }
    
    /**
     * Register a webhook handler
     *
     * @param string $event Event type (e.g., 'voucher.delivered', 'route.updated')
     * @param callable $handler Handler function
     */
    public function registerHandler(string $event, callable $handler): void
    {
        $this->handlers[$event] = $handler;
    }
    
    /**
     * Process incoming webhook
     *
     * @param array $headers Request headers
     * @param string $body Raw request body
     * @return array Response data
     * @throws \Exception
     */
    public function process(array $headers, string $body): array
    {
        // Validate signature
        if (!$this->authenticator->validateWebhookSignature($headers, $body)) {
            throw new \Exception('Invalid webhook signature', 401);
        }
        
        // Parse body
        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON body', 400);
        }
        
        // Get event type
        $eventType = $data['event_type'] ?? $data['type'] ?? 'unknown';
        
        // Call registered handler
        if (isset($this->handlers[$eventType])) {
            $handler = $this->handlers[$eventType];
            return $handler($data);
        }
        
        // Default response
        return [
            'status' => 'success',
            'message' => 'Webhook received',
            'event_type' => $eventType,
        ];
    }
    
    /**
     * Handle voucher status update
     *
     * @param array $data
     * @return array
     */
    public function handleVoucherStatus(array $data): array
    {
        $voucherId = $data['voucher_id'] ?? null;
        $status = $data['status'] ?? null;
        $timestamp = $data['timestamp'] ?? time();
        
        // Process based on status
        switch ($status) {
            case 'delivered':
                // Handle successful delivery
                return $this->handleDelivered($data);
                
            case 'failed':
                // Handle failed delivery
                return $this->handleFailed($data);
                
            case 'returned':
                // Handle returned package
                return $this->handleReturned($data);
                
            default:
                // Handle other statuses
                return [
                    'status' => 'success',
                    'message' => 'Status update received',
                    'voucher_id' => $voucherId,
                    'new_status' => $status,
                ];
        }
    }
    
    /**
     * Handle successful delivery
     *
     * @param array $data
     * @return array
     */
    private function handleDelivered(array $data): array
    {
        return [
            'status' => 'success',
            'message' => 'Delivery confirmed',
            'voucher_id' => $data['voucher_id'],
            'delivered_at' => $data['timestamp'],
            'proof' => [
                'signature' => $data['signature'] ?? null,
                'photo' => $data['photo'] ?? null,
                'recipient' => $data['recipient'] ?? null,
            ],
        ];
    }
    
    /**
     * Handle failed delivery
     *
     * @param array $data
     * @return array
     */
    private function handleFailed(array $data): array
    {
        return [
            'status' => 'success',
            'message' => 'Delivery failure recorded',
            'voucher_id' => $data['voucher_id'],
            'failed_at' => $data['timestamp'],
            'reason' => $data['reason'] ?? 'Unknown',
            'retry_scheduled' => $data['retry_scheduled'] ?? false,
        ];
    }
    
    /**
     * Handle returned package
     *
     * @param array $data
     * @return array
     */
    private function handleReturned(array $data): array
    {
        return [
            'status' => 'success',
            'message' => 'Return processed',
            'voucher_id' => $data['voucher_id'],
            'returned_at' => $data['timestamp'],
            'reason' => $data['reason'] ?? 'Customer request',
        ];
    }
    
    /**
     * Handle route update
     *
     * @param array $data
     * @return array
     */
    public function handleRouteUpdate(array $data): array
    {
        return [
            'status' => 'success',
            'message' => 'Route update received',
            'route_id' => $data['route_id'] ?? null,
            'driver_id' => $data['driver_id'] ?? null,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'stops' => count($data['stops'] ?? []),
        ];
    }
}