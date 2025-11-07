<?php

require_once __DIR__ . '/../vendor/autoload.php';

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exception\ApiException;

// Initialize client
$clientId = 'your_client_id';
$clientSecret = 'your_client_secret';
$environment = 'staging'; // or 'production'

$client = new Client($clientId, $clientSecret, $environment, [
    'debug' => true, // Enable debug logging
    'timeout' => 30, // Request timeout in seconds
]);

try {
    // Test connection
    if ($client->testConnection()) {
        echo "Connection successful!\n";
    }
    
    // Example 1: Get PUDO points near a location
    $latitude = 37.9838;
    $longitude = 23.7275; // Athens coordinates
    
    $pudoPoints = $client->pudo()->getNearby($latitude, $longitude, [
        'radius' => 5000, // 5km radius
        'limit' => 10,
    ]);
    
    echo "Found " . count($pudoPoints) . " PUDO points\n";
    
    // Example 2: Create a voucher
    $orderData = [
        'order_id' => 'WC-12345',
        'reference' => 'Order #12345',
        'weight' => 2.5, // kg
        'value' => 50.00, // EUR
        'description' => 'E-commerce order',
    ];
    
    $customerData = [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '+306912345678',
        'language' => 'el',
    ];
    
    $addressData = [
        'street' => 'Ermou',
        'number' => '123',
        'postal_code' => '10563',
        'city' => 'Athens',
        'country' => 'GR',
        'latitude' => 37.9838,
        'longitude' => 23.7275,
        'notes' => 'Ring doorbell twice',
    ];
    
    $options = [
        'type' => 'delivery',
        'service_type' => 'standard',
        'cod_amount' => 50.00, // Cash on delivery
        'time_window' => [
            'from' => '09:00',
            'to' => '12:00',
        ],
    ];
    
    // Prepare voucher data
    $voucherData = $client->voucher()->prepareVoucherData(
        $orderData,
        $customerData,
        $addressData,
        $options
    );
    
    // Create voucher
    $voucher = $client->voucher()->create($voucherData);
    echo "Voucher created: " . $voucher['id'] . "\n";
    
    // Example 3: Calculate price
    $priceData = [
        'from_address' => [
            'postal_code' => '10563',
            'city' => 'Athens',
        ],
        'to_address' => [
            'postal_code' => '54621',
            'city' => 'Thessaloniki',
        ],
        'weight' => 2.5,
        'service_type' => 'express',
        'cod_amount' => 50.00,
    ];
    
    $price = $client->voucher()->calculatePrice($priceData);
    echo "Calculated price: €" . $price['amount'] . "\n";
    
    // Example 4: Get voucher status
    $voucherId = 'voucher_123';
    $voucherDetails = $client->voucher()->get($voucherId);
    echo "Voucher status: " . $voucherDetails['status'] . "\n";
    
    // Example 5: Get fulfillment events
    $events = $client->fulfillment()->getEvents([
        'from_date' => date('Y-m-d', strtotime('-7 days')),
        'to_date' => date('Y-m-d'),
    ]);
    
    echo "Found " . count($events) . " fulfillment events\n";
    
    // Example 6: List projects
    $projects = $client->project()->list();
    foreach ($projects as $project) {
        echo "Project: " . $project['name'] . " (ID: " . $project['id'] . ")\n";
    }
    
    // Example 7: List depots
    $depots = $client->depot()->list();
    foreach ($depots as $depot) {
        echo "Depot: " . $depot['name'] . " at " . $depot['address'] . "\n";
    }
    
} catch (ApiException $e) {
    echo "API Error: " . $e->getMessage() . "\n";
    
    if ($e->isAuthenticationError()) {
        echo "Please check your API credentials\n";
    } elseif ($e->isValidationError()) {
        echo "Please check your request data\n";
    } elseif ($e->isServerError()) {
        echo "Server error, please try again later\n";
    }
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}