<?php

namespace LastMily\ApiClient\Resources;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * Vouchers Resource
 * 
 * Handles voucher-related API operations
 */
class Vouchers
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
     * Create a new voucher and stop point
     * 
     * @param array $data Voucher data
     * @return array
     * @throws ApiException
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/voucher', $data);
    }
    
    /**
     * Get voucher information
     * 
     * @param string $voucherId
     * @return array
     * @throws ApiException
     */
    public function get(string $voucherId): array
    {
        return $this->client->request('GET', "/voucher/{$voucherId}");
    }
    
    /**
     * Update voucher
     * 
     * @param string $voucherId
     * @param array $data
     * @return array
     * @throws ApiException
     */
    public function update(string $voucherId, array $data): array
    {
        return $this->client->request('PUT', "/voucher/{$voucherId}", $data);
    }
    
    /**
     * Delete voucher
     * 
     * @param string $voucherId
     * @return array
     * @throws ApiException
     */
    public function delete(string $voucherId): array
    {
        return $this->client->request('DELETE', "/voucher/{$voucherId}");
    }
    
    /**
     * Import multiple vouchers with addresses
     * 
     * @param array $vouchers Array of voucher data
     * @return array
     * @throws ApiException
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
     * @throws ApiException
     */
    public function getImportStatus(string $importId): array
    {
        return $this->client->request('GET', "/company/import/{$importId}");
    }
    
    /**
     * Calculate voucher price
     * 
     * @param array $data Price calculation parameters
     * @return array
     * @throws ApiException
     */
    public function calculatePrice(array $data): array
    {
        return $this->client->request('POST', '/voucher-price-calculator', $data);
    }
    
    /**
     * Get voucher in printable format
     * 
     * @param string $voucherId
     * @param string $format Format (pdf, zpl, etc.)
     * @return array
     * @throws ApiException
     */
    public function getPrintable(string $voucherId, string $format = 'pdf'): array
    {
        // Use POST method with correct body format
        $data = [
            'shipment_id' => intval($voucherId),
            'returnPdf' => true,
            'printSettings' => [
                'paperSize' => strtoupper($format) === 'PDF' ? 'A4' : strtoupper($format),
                'hideReceiverPhone' => false
            ]
        ];
        
        return $this->client->request('POST', 'v1/shipper/voucher-print', $data);
    }
    
    /**
     * Create voucher with full details
     * 
     * @param array $params Voucher parameters
     * @return array
     * @throws ApiException
     */
    public function createFull(array $params): array
    {
        $voucherData = [
            'external_id' => $params['external_id'] ?? null,
            'external_number' => $params['external_number'] ?? null,
            'pickup' => [
                'address' => $params['pickup_address'] ?? '',
                'address_2' => $params['pickup_address_2'] ?? '',
                'postal_code' => $params['pickup_postal_code'] ?? '',
                'city' => $params['pickup_city'] ?? '',
                'country' => $params['pickup_country'] ?? 'GR',
                'latitude' => $params['pickup_latitude'] ?? null,
                'longitude' => $params['pickup_longitude'] ?? null,
                'contact_name' => $params['pickup_contact_name'] ?? '',
                'contact_phone' => $params['pickup_contact_phone'] ?? '',
                'contact_email' => $params['pickup_contact_email'] ?? '',
                'notes' => $params['pickup_notes'] ?? '',
            ],
            'delivery' => [
                'address' => $params['delivery_address'] ?? '',
                'address_2' => $params['delivery_address_2'] ?? '',
                'postal_code' => $params['delivery_postal_code'] ?? '',
                'city' => $params['delivery_city'] ?? '',
                'country' => $params['delivery_country'] ?? 'GR',
                'latitude' => $params['delivery_latitude'] ?? null,
                'longitude' => $params['delivery_longitude'] ?? null,
                'contact_name' => $params['delivery_contact_name'] ?? '',
                'contact_phone' => $params['delivery_contact_phone'] ?? '',
                'contact_email' => $params['delivery_contact_email'] ?? '',
                'notes' => $params['delivery_notes'] ?? '',
            ],
            'package' => [
                'weight' => $params['weight'] ?? 0,
                'width' => $params['width'] ?? 0,
                'height' => $params['height'] ?? 0,
                'length' => $params['length'] ?? 0,
                'pieces' => $params['pieces'] ?? 1,
                'description' => $params['description'] ?? '',
                'value' => $params['value'] ?? 0,
                'fragile' => $params['fragile'] ?? false,
            ],
            'services' => [
                'cod' => $params['cod'] ?? false,
                'cod_amount' => $params['cod_amount'] ?? 0,
                'insurance' => $params['insurance'] ?? false,
                'insurance_amount' => $params['insurance_amount'] ?? 0,
                'return_documents' => $params['return_documents'] ?? false,
                'saturday_delivery' => $params['saturday_delivery'] ?? false,
                'time_window' => $params['time_window'] ?? null,
            ],
            'metadata' => $params['metadata'] ?? [],
        ];
        
        // Remove null values
        $voucherData = array_filter($voucherData, function($value) {
            return !is_null($value);
        });
        
        return $this->create($voucherData);
    }
}