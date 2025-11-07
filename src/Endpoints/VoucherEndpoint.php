<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Voucher endpoint handler
 */
class VoucherEndpoint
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
     * Create a new voucher with stop point
     *
     * @param array $data Voucher data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/voucher', $data);
    }
    
    /**
     * Get voucher details
     *
     * @param string $voucherId
     * @return array
     */
    public function get(string $voucherId): array
    {
        return $this->client->request('GET', '/voucher', [], ['id' => $voucherId]);
    }
    
    /**
     * Import multiple vouchers
     *
     * @param array $vouchers Array of voucher data
     * @return array
     */
    public function import(array $vouchers): array
    {
        return $this->client->request('POST', '/company/import', [
            'vouchers' => $vouchers
        ]);
    }
    
    /**
     * Get import status
     *
     * @param string $importId
     * @return array
     */
    public function getImportStatus(string $importId): array
    {
        return $this->client->request('GET', '/company/import', [], ['import_id' => $importId]);
    }
    
    /**
     * Calculate voucher price
     *
     * @param array $data Price calculation data
     * @return array
     */
    public function calculatePrice(array $data): array
    {
        return $this->client->request('POST', '/voucher-price-calculator', $data);
    }
    
    /**
     * Get voucher in printable format
     *
     * @param string $voucherId
     * @param string $format 'pdf' or 'zpl'
     * @return array
     */
    public function getPrintable(string $voucherId, string $format = 'pdf'): array
    {
        return $this->client->request('GET', '/voucher-print', [], [
            'voucher_id' => $voucherId,
            'format' => $format
        ]);
    }
    
    /**
     * Create voucher data structure
     *
     * @param array $orderData
     * @param array $customerData
     * @param array $addressData
     * @param array $options
     * @return array
     */
    public function prepareVoucherData(array $orderData, array $customerData, array $addressData, array $options = []): array
    {
        $voucher = [
            'external_id' => $orderData['order_id'] ?? uniqid('order_'),
            'external_reference' => $orderData['reference'] ?? '',
            'project_id' => $options['project_id'] ?? null,
            'depot_id' => $options['depot_id'] ?? null,
            'type' => $options['type'] ?? 'delivery', // delivery, pickup, return
            'service_type' => $options['service_type'] ?? 'standard', // standard, express, same_day
            
            'customer' => [
                'name' => $customerData['name'],
                'email' => $customerData['email'] ?? '',
                'phone' => $customerData['phone'],
                'language' => $customerData['language'] ?? 'el',
            ],
            
            'address' => [
                'street' => $addressData['street'],
                'number' => $addressData['number'] ?? '',
                'floor' => $addressData['floor'] ?? '',
                'apartment' => $addressData['apartment'] ?? '',
                'postal_code' => $addressData['postal_code'],
                'city' => $addressData['city'],
                'region' => $addressData['region'] ?? '',
                'country' => $addressData['country'] ?? 'GR',
                'latitude' => $addressData['latitude'] ?? null,
                'longitude' => $addressData['longitude'] ?? null,
                'notes' => $addressData['notes'] ?? '',
            ],
            
            'packages' => $orderData['packages'] ?? [[
                'weight' => $orderData['weight'] ?? 1,
                'length' => $orderData['length'] ?? null,
                'width' => $orderData['width'] ?? null,
                'height' => $orderData['height'] ?? null,
                'description' => $orderData['description'] ?? '',
                'value' => $orderData['value'] ?? 0,
            ]],
            
            'services' => [],
        ];
        
        // Add COD if needed
        if (!empty($options['cod_amount'])) {
            $voucher['services'][] = [
                'type' => 'cod',
                'amount' => $options['cod_amount'],
            ];
        }
        
        // Add time window if specified
        if (!empty($options['time_window'])) {
            $voucher['services'][] = [
                'type' => 'time_window',
                'from' => $options['time_window']['from'],
                'to' => $options['time_window']['to'],
            ];
        }
        
        // Add PUDO point if specified
        if (!empty($options['pudo_id'])) {
            $voucher['pudo_id'] = $options['pudo_id'];
            $voucher['type'] = 'pudo';
        }
        
        return $voucher;
    }
}