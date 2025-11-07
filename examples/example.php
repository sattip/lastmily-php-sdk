<?php

require_once __DIR__ . '/../vendor/autoload.php';

use LastMily\ApiClient\LastMily;
use LastMily\ApiClient\Exceptions\ApiException;

// Configuration
$clientId = 'YOUR_CLIENT_ID';
$clientSecret = 'YOUR_CLIENT_SECRET';

// Initialize the LastMily client
$lastmily = new LastMily($clientId, $clientSecret, [
    'environment' => 'staging', // Use 'production' for live
    'debug' => true, // Enable debug logging
]);

try {
    // Test connection
    echo "Testing connection...\n";
    if ($lastmily->testConnection()) {
        echo "✓ Connected successfully!\n\n";
    } else {
        echo "✗ Connection failed!\n";
        exit(1);
    }
    
    // Example 1: Get nearby PUDO points
    echo "Example 1: Finding nearby PUDO points\n";
    echo "=====================================\n";
    
    $points = $lastmily->getNearbyPickupPoints(
        37.9838096, // Athens latitude
        23.7275388, // Athens longitude
        5000 // 5km radius
    );
    
    echo "Found " . count($points) . " pickup points:\n";
    foreach (array_slice($points, 0, 5) as $point) {
        echo sprintf(
            "- %s\n  %s, %s %s\n  Type: %s | Distance: %sm\n\n",
            $point['name'],
            $point['address'],
            $point['postal_code'],
            $point['city'],
            $point['type'],
            $point['distance'] ?? 'N/A'
        );
    }
    
    // Example 2: Create a shipment
    echo "\nExample 2: Creating a shipment\n";
    echo "===============================\n";
    
    $shipmentData = [
        'external_id' => 'TEST-' . time(),
        'external_number' => 'ORDER-' . rand(1000, 9999),
        
        // Sender information
        'pickup_address' => 'Ερμού 123',
        'pickup_postal_code' => '10563',
        'pickup_city' => 'Αθήνα',
        'pickup_country' => 'GR',
        'pickup_contact_name' => 'Test Sender',
        'pickup_contact_phone' => '+306901234567',
        'pickup_contact_email' => 'sender@example.com',
        'pickup_notes' => '1st floor',
        
        // Recipient information
        'delivery_address' => 'Σταδίου 456',
        'delivery_postal_code' => '10564',
        'delivery_city' => 'Αθήνα',
        'delivery_country' => 'GR',
        'delivery_contact_name' => 'Test Recipient',
        'delivery_contact_phone' => '+306907654321',
        'delivery_contact_email' => 'recipient@example.com',
        'delivery_notes' => 'Ring doorbell twice',
        
        // Package details
        'weight' => 2.5,
        'width' => 30,
        'height' => 20,
        'length' => 40,
        'pieces' => 1,
        'description' => 'Test package',
        'value' => 50.00,
        
        // Services
        'cod' => true,
        'cod_amount' => 50.00,
        'insurance' => false,
    ];
    
    $shipment = $lastmily->createShipment($shipmentData);
    echo "✓ Shipment created successfully!\n";
    echo "  Voucher ID: " . $shipment['voucher_id'] . "\n";
    echo "  Tracking Number: " . $shipment['tracking_number'] . "\n";
    echo "  Status: " . $shipment['status'] . "\n";
    
    // Example 3: Calculate shipping price
    echo "\nExample 3: Calculating shipping price\n";
    echo "=====================================\n";
    
    $priceParams = [
        'from_postal_code' => '10563',
        'to_postal_code' => '54624', // Thessaloniki
        'weight' => 5.0,
        'pieces' => 2,
        'cod' => true,
        'cod_amount' => 120.00,
        'service_type' => 'standard',
    ];
    
    $priceInfo = $lastmily->calculatePrice($priceParams);
    echo "Shipping cost breakdown:\n";
    echo "  Base price: €" . ($priceInfo['base_price'] ?? 0) . "\n";
    echo "  COD fee: €" . ($priceInfo['cod_fee'] ?? 0) . "\n";
    echo "  Total: €" . ($priceInfo['total_price'] ?? 0) . "\n";
    echo "  Estimated delivery: " . ($priceInfo['estimated_days'] ?? 'N/A') . " days\n";
    
    // Example 4: Track shipment
    if (isset($shipment['voucher_id'])) {
        echo "\nExample 4: Tracking shipment\n";
        echo "============================\n";
        
        $tracking = $lastmily->trackShipment($shipment['voucher_id']);
        echo "Tracking information:\n";
        echo "  Status: " . $tracking['status'] . "\n";
        echo "  Current location: " . ($tracking['current_location'] ?? 'N/A') . "\n";
        
        if (!empty($tracking['events'])) {
            echo "  Recent events:\n";
            foreach (array_slice($tracking['events'], 0, 3) as $event) {
                echo sprintf(
                    "    - %s: %s\n",
                    $event['timestamp'],
                    $event['description']
                );
            }
        }
    }
    
    // Example 5: Get printable label
    if (isset($shipment['voucher_id'])) {
        echo "\nExample 5: Getting shipping label\n";
        echo "=================================\n";
        
        $label = $lastmily->getLabel($shipment['voucher_id'], 'pdf');
        if (!empty($label['content'])) {
            $filename = 'label_' . $shipment['voucher_id'] . '.pdf';
            file_put_contents($filename, base64_decode($label['content']));
            echo "✓ Label saved as: $filename\n";
        }
    }
    
    // Example 6: Search PUDO points by postal code
    echo "\nExample 6: Search PUDO points by postal code\n";
    echo "============================================\n";
    
    $pudoPoints = $lastmily->pudoPoints->getByPostalCode('10563');
    echo "Found " . count($pudoPoints) . " PUDO points in postal code 10563\n";
    
    // Example 7: Get project information
    echo "\nExample 7: Getting project information\n";
    echo "=====================================\n";
    
    $projects = $lastmily->projects->list();
    if (!empty($projects)) {
        $project = $projects[0];
        echo "Project: " . $project['name'] . "\n";
        echo "  ID: " . $project['id'] . "\n";
        echo "  Status: " . $project['status'] . "\n";
        
        // Get project settings
        $settings = $lastmily->projects->getSettings($project['id']);
        echo "  Settings:\n";
        foreach ($settings as $key => $value) {
            echo "    - $key: " . (is_array($value) ? json_encode($value) : $value) . "\n";
        }
    }
    
} catch (ApiException $e) {
    echo "\n✗ API Error occurred:\n";
    echo "  Message: " . $e->getMessage() . "\n";
    echo "  Code: " . $e->getCode() . "\n";
    
    if ($e->isAuthenticationError()) {
        echo "  Type: Authentication Error\n";
        echo "  Solution: Check your Client ID and Client Secret\n";
    } elseif ($e->isValidationError()) {
        echo "  Type: Validation Error\n";
        $errors = $e->getValidationErrors();
        if (!empty($errors)) {
            echo "  Validation errors:\n";
            foreach ($errors as $field => $messages) {
                echo "    - $field: " . implode(', ', $messages) . "\n";
            }
        }
    } elseif ($e->isRateLimitError()) {
        echo "  Type: Rate Limit Error\n";
        echo "  Solution: Please wait before making more requests\n";
    }
    
    $errorData = $e->getErrorData();
    if (!empty($errorData)) {
        echo "  Additional data: " . json_encode($errorData, JSON_PRETTY_PRINT) . "\n";
    }
    
} catch (Exception $e) {
    echo "\n✗ Unexpected error: " . $e->getMessage() . "\n";
}

echo "\n";