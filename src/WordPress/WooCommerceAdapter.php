<?php

namespace LastMily\ApiClient\WordPress;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exception\ApiException;

/**
 * WooCommerce adapter for LastMily API
 */
class WooCommerceAdapter
{
    /**
     * @var Client
     */
    private $client;
    
    /**
     * @var array
     */
    private $config;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->config = $this->getConfig();
        
        if ($this->isConfigured()) {
            $this->client = new Client(
                $this->config['client_id'],
                $this->config['client_secret'],
                $this->config['environment'],
                [
                    'debug' => $this->config['debug_mode'],
                    'timeout' => 30,
                ]
            );
        }
    }
    
    /**
     * Get configuration from WordPress options
     *
     * @return array
     */
    private function getConfig(): array
    {
        return [
            'client_id' => get_option('lastmily_api_key', ''),
            'client_secret' => get_option('lastmily_project_id', ''),
            'environment' => get_option('lastmily_environment', 'staging'),
            'debug_mode' => (bool) get_option('lastmily_debug_mode', false),
            'google_maps_key' => get_option('lastmily_google_maps_key', ''),
        ];
    }
    
    /**
     * Check if API is configured
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        return !empty($this->config['client_id']) && !empty($this->config['client_secret']);
    }
    
    /**
     * Get API client
     *
     * @return Client|null
     */
    public function getClient(): ?Client
    {
        return $this->client;
    }
    
    /**
     * Test API connection
     *
     * @return bool
     */
    public function testConnection(): bool
    {
        if (!$this->isConfigured()) {
            return false;
        }
        
        try {
            return $this->client->testConnection();
        } catch (\Exception $e) {
            $this->logError('Connection test failed', $e);
            return false;
        }
    }
    
    /**
     * Create voucher from WooCommerce order
     *
     * @param \WC_Order $order
     * @param array $options
     * @return array|false
     */
    public function createVoucherFromOrder(\WC_Order $order, array $options = [])
    {
        if (!$this->isConfigured()) {
            return false;
        }
        
        try {
            // Prepare order data
            $orderData = [
                'order_id' => $order->get_id(),
                'reference' => $order->get_order_number(),
                'weight' => $this->calculateOrderWeight($order),
                'value' => $order->get_total(),
                'description' => $this->getOrderDescription($order),
            ];
            
            // Prepare customer data
            $customerData = [
                'name' => $order->get_formatted_billing_full_name(),
                'email' => $order->get_billing_email(),
                'phone' => $order->get_billing_phone(),
                'language' => substr(get_locale(), 0, 2),
            ];
            
            // Prepare address data
            $addressData = [
                'street' => $order->get_shipping_address_1(),
                'number' => '', // Extract from street if needed
                'floor' => '',
                'apartment' => $order->get_shipping_address_2(),
                'postal_code' => $order->get_shipping_postcode(),
                'city' => $order->get_shipping_city(),
                'region' => $order->get_shipping_state(),
                'country' => $order->get_shipping_country(),
                'notes' => $order->get_customer_note(),
            ];
            
            // Add coordinates if available
            if ($latitude = $order->get_meta('_shipping_latitude')) {
                $addressData['latitude'] = floatval($latitude);
            }
            if ($longitude = $order->get_meta('_shipping_longitude')) {
                $addressData['longitude'] = floatval($longitude);
            }
            
            // Merge with provided options
            $options = array_merge([
                'type' => 'delivery',
                'service_type' => 'standard',
                'project_id' => get_option('lastmily_default_project_id'),
                'depot_id' => get_option('lastmily_default_depot_id'),
            ], $options);
            
            // Add COD if payment method is COD
            if ($order->get_payment_method() === 'cod') {
                $options['cod_amount'] = $order->get_total();
            }
            
            // Check for PUDO selection
            if ($pudoId = $order->get_meta('_lastmily_pudo_id')) {
                $options['pudo_id'] = $pudoId;
            }
            
            // Prepare voucher data
            $voucherData = $this->client->voucher()->prepareVoucherData(
                $orderData,
                $customerData,
                $addressData,
                $options
            );
            
            // Create voucher
            $voucher = $this->client->voucher()->create($voucherData);
            
            // Save voucher ID to order
            $order->update_meta_data('_lastmily_voucher_id', $voucher['id']);
            $order->update_meta_data('_lastmily_tracking_number', $voucher['tracking_number'] ?? '');
            $order->update_meta_data('_lastmily_voucher_created', current_time('mysql'));
            $order->save();
            
            // Add order note
            $order->add_order_note(sprintf(
                __('LastMily voucher created: %s', 'woocommerce-lastmily'),
                $voucher['id']
            ));
            
            return $voucher;
            
        } catch (ApiException $e) {
            $this->logError('Failed to create voucher for order ' . $order->get_id(), $e);
            
            $order->add_order_note(sprintf(
                __('Failed to create LastMily voucher: %s', 'woocommerce-lastmily'),
                $e->getMessage()
            ));
            
            return false;
        }
    }
    
    /**
     * Get PUDO points for checkout
     *
     * @param float $latitude
     * @param float $longitude
     * @param array $options
     * @return array
     */
    public function getPudoPoints(float $latitude, float $longitude, array $options = []): array
    {
        if (!$this->isConfigured()) {
            return [];
        }
        
        try {
            $points = $this->client->pudo()->getNearby($latitude, $longitude, $options);
            
            // Format for WooCommerce
            return array_map(function($point) {
                return [
                    'id' => $point['id'],
                    'name' => $point['name'],
                    'address' => $point['address'],
                    'city' => $point['city'],
                    'postal_code' => $point['postal_code'],
                    'latitude' => $point['latitude'],
                    'longitude' => $point['longitude'],
                    'distance' => $point['distance'] ?? null,
                    'opening_hours' => $point['opening_hours'] ?? [],
                    'features' => $point['features'] ?? [],
                    'photo' => $point['photo'] ?? '',
                    'accepts_cod' => in_array('cod', $point['features'] ?? []),
                    'has_parking' => in_array('parking', $point['features'] ?? []),
                ];
            }, $points);
            
        } catch (ApiException $e) {
            $this->logError('Failed to get PUDO points', $e);
            return [];
        }
    }
    
    /**
     * Update voucher status from webhook
     *
     * @param array $webhookData
     * @return bool
     */
    public function updateVoucherStatus(array $webhookData): bool
    {
        $voucherId = $webhookData['voucher_id'] ?? null;
        $status = $webhookData['status'] ?? null;
        
        if (!$voucherId || !$status) {
            return false;
        }
        
        // Find order by voucher ID
        $args = [
            'meta_key' => '_lastmily_voucher_id',
            'meta_value' => $voucherId,
            'post_type' => 'shop_order',
            'post_status' => 'any',
            'numberposts' => 1,
        ];
        
        $orders = get_posts($args);
        
        if (empty($orders)) {
            $this->logError('Order not found for voucher: ' . $voucherId);
            return false;
        }
        
        $order = wc_get_order($orders[0]->ID);
        
        // Update order based on status
        switch ($status) {
            case 'delivered':
                $order->update_status('completed', __('Order delivered by LastMily', 'woocommerce-lastmily'));
                $order->update_meta_data('_lastmily_delivered_at', $webhookData['timestamp'] ?? current_time('mysql'));
                
                if (isset($webhookData['signature'])) {
                    $order->update_meta_data('_lastmily_delivery_signature', $webhookData['signature']);
                }
                if (isset($webhookData['photo'])) {
                    $order->update_meta_data('_lastmily_delivery_photo', $webhookData['photo']);
                }
                break;
                
            case 'failed':
                $order->add_order_note(sprintf(
                    __('LastMily delivery failed: %s', 'woocommerce-lastmily'),
                    $webhookData['reason'] ?? 'Unknown reason'
                ));
                $order->update_meta_data('_lastmily_failed_at', $webhookData['timestamp'] ?? current_time('mysql'));
                break;
                
            case 'returned':
                $order->update_status('refunded', __('Order returned by LastMily', 'woocommerce-lastmily'));
                $order->update_meta_data('_lastmily_returned_at', $webhookData['timestamp'] ?? current_time('mysql'));
                break;
                
            default:
                $order->add_order_note(sprintf(
                    __('LastMily status update: %s', 'woocommerce-lastmily'),
                    $status
                ));
                break;
        }
        
        $order->update_meta_data('_lastmily_last_status', $status);
        $order->update_meta_data('_lastmily_last_update', current_time('mysql'));
        $order->save();
        
        return true;
    }
    
    /**
     * Calculate order weight
     *
     * @param \WC_Order $order
     * @return float
     */
    private function calculateOrderWeight(\WC_Order $order): float
    {
        $weight = 0;
        
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            if ($product && $product->get_weight()) {
                $weight += floatval($product->get_weight()) * $item->get_quantity();
            }
        }
        
        return $weight ?: 1.0; // Default to 1kg if no weight
    }
    
    /**
     * Get order description
     *
     * @param \WC_Order $order
     * @return string
     */
    private function getOrderDescription(\WC_Order $order): string
    {
        $items = [];
        
        foreach ($order->get_items() as $item) {
            $items[] = $item->get_name() . ' x' . $item->get_quantity();
        }
        
        return implode(', ', $items);
    }
    
    /**
     * Log error
     *
     * @param string $message
     * @param \Exception|null $exception
     */
    private function logError(string $message, \Exception $exception = null): void
    {
        if ($this->config['debug_mode']) {
            $logMessage = '[LastMily] ' . $message;
            
            if ($exception) {
                $logMessage .= ': ' . $exception->getMessage();
            }
            
            error_log($logMessage);
        }
    }
}