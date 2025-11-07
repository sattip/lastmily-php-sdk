# LastMily PHP SDK

Official PHP SDK for integrating with the LastMily External API, built according to the OpenAPI specification.

## Installation

```bash
composer require lastmily/php-sdk
```

## Quick Start

```php
use LastMily\ApiClient\Client;

// Initialize client
$client = new Client(
    'your_client_id',
    'your_client_secret',
    'production' // or 'staging'
);

// Test connection
if ($client->testConnection()) {
    echo "Connected successfully!";
}
```

## Authentication

The library handles authentication automatically using HMAC-SHA256 signatures as specified in the LastMily API documentation.

### Required Credentials
- **Client ID**: Your unique identifier
- **Client Secret**: Your secret key for signing requests

## Available Endpoints

### Voucher Operations
```php
// Create a voucher
$voucher = $client->voucher()->create([
    'external_id' => 'ORDER-123',
    'customer' => [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '+306912345678'
    ],
    'address' => [
        'street' => 'Ermou',
        'number' => '123',
        'postal_code' => '10563',
        'city' => 'Athens'
    ]
]);

// Get voucher details
$details = $client->voucher()->get('voucher_id');

// Calculate price
$price = $client->voucher()->calculatePrice([
    'weight' => 2.5,
    'service_type' => 'express'
]);
```

### PUDO Points
```php
// Get nearby PUDO points
$points = $client->pudo()->getNearby(37.9838, 23.7275, [
    'radius' => 5000, // 5km
    'limit' => 10
]);

// Get PUDO by address
$points = $client->pudo()->getByAddress('Athens, Greece');

// Filter by features
$filtered = $client->pudo()->filterByFeatures($points, ['cod', 'parking']);
```

### Projects
```php
// List projects
$projects = $client->project()->list();

// Get project details
$project = $client->project()->get('project_id');

// Report a problem
$client->project()->reportProblem('project_id', [
    'type' => 'delivery_issue',
    'description' => 'Cannot access building'
]);
```

### Fulfillment
```php
// Get fulfillment events
$events = $client->fulfillment()->getEvents([
    'from_date' => '2024-01-01',
    'to_date' => '2024-01-31'
]);

// Report fulfillment status
$client->fulfillment()->reportStatus('voucher_id', 'delivered', [
    'signature' => 'base64_signature',
    'photo' => 'base64_photo'
]);
```

### Depots
```php
// List all depots
$depots = $client->depot()->list();

// Get nearest depot
$nearest = $client->depot()->getNearest(37.9838, 23.7275);
```

### Drivers
```php
// List drivers
$drivers = $client->driver()->list();

// Report driver location
$client->driver()->reportLocation('driver_id', 37.9838, 23.7275);
```

## WooCommerce Integration

The library includes a WooCommerce adapter for easy integration:

```php
use LastMily\ApiClient\WordPress\WooCommerceAdapter;

$adapter = new WooCommerceAdapter();

// Test connection
if ($adapter->testConnection()) {
    echo "API configured correctly!";
}

// Create voucher from order
$order = wc_get_order(123);
$voucher = $adapter->createVoucherFromOrder($order, [
    'service_type' => 'express'
]);

// Get PUDO points for checkout
$points = $adapter->getPudoPoints(37.9838, 23.7275, [
    'radius' => 5000
]);
```

## Webhook Handling

```php
use LastMily\ApiClient\Webhook\WebhookHandler;

$handler = new WebhookHandler('client_id', 'client_secret');

// Register event handlers
$handler->registerHandler('voucher.delivered', function($data) {
    // Handle delivered voucher
    return ['status' => 'success'];
});

// Process incoming webhook
try {
    $response = $handler->process($_SERVER, file_get_contents('php://input'));
    echo json_encode($response);
} catch (\Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode(['error' => $e->getMessage()]);
}
```

## Error Handling

```php
use LastMily\ApiClient\Exception\ApiException;

try {
    $voucher = $client->voucher()->create($data);
} catch (ApiException $e) {
    if ($e->isAuthenticationError()) {
        // Handle authentication error (401)
        echo "Invalid credentials";
    } elseif ($e->isValidationError()) {
        // Handle validation error (400, 422)
        echo "Invalid data: " . $e->getMessage();
    } elseif ($e->isServerError()) {
        // Handle server error (5xx)
        echo "Server error, please try again";
    }
}
```

## Configuration Options

```php
$client = new Client($clientId, $clientSecret, 'production', [
    'debug' => true,          // Enable debug logging
    'timeout' => 30,          // Request timeout in seconds
    'verify_ssl' => true,     // Verify SSL certificates
    'base_url' => 'custom_url' // Override base URL (optional)
]);
```

## Development

### Running Tests
```bash
composer test
```

### Code Style
```bash
composer cs-fix
```

## API Documentation

For complete API documentation, refer to the [LastMily External API documentation](https://apps.lastmily.com/api/documentation).

## Support

For support, please contact:
- Email: support@lastmily.com
- Documentation: https://docs.lastmily.com

## License

This library is licensed under the MIT License.