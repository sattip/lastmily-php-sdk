<?php

namespace LastMily\ApiClient;

use LastMily\ApiClient\Auth\Authenticator;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * Simplified LastMily API Client using CURL instead of Guzzle
 * This avoids any output issues from Guzzle
 */
class SimpleClient
{
    private $authenticator;
    private $baseUrl;
    private $debug;
    
    public function __construct(string $clientId, string $clientSecret, array $options = [])
    {
        $environment = $options['environment'] ?? 'production';
        $this->baseUrl = $environment === 'production' 
            ? 'https://apps.lastmily.com/api/external/v1'
            : 'https://staging-apps.lastmily.com/api/external/v1';
        
        if (isset($options['base_url'])) {
            $this->baseUrl = $options['base_url'];
        }
        
        $this->debug = $options['debug'] ?? false;
        $this->authenticator = new Authenticator($clientId, $clientSecret);
    }
    
    /**
     * Make an API request using CURL
     */
    public function request(string $method, string $endpoint, array $data = []): array
    {
        // Build URL
        $url = $this->baseUrl . $endpoint;
        
        // Handle query parameters for GET requests
        if ($method === 'GET' && !empty($data)) {
            $url .= '?' . http_build_query($data);
            $body = null;
        } else {
            $body = !empty($data) ? json_encode($data) : null;
        }
        
        // Get auth headers
        $headers = $this->authenticator->getAuthHeaders($body);
        $headers['Content-Type'] = 'application/json';
        $headers['Accept'] = 'application/json';
        
        // Log request if debug is enabled
        if ($this->debug && function_exists('wc_get_logger')) {
            $logger = wc_get_logger();
            $context = array('source' => 'lastmily-api');
            $logger->debug("API Request - Method: $method, URL: $url", $context);
        }
        
        // Initialize CURL
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        
        // Set headers
        $headerArray = array();
        foreach ($headers as $key => $value) {
            $headerArray[] = "$key: $value";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headerArray);
        
        // Set body for POST/PUT
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        
        // Execute request
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        // Handle CURL errors
        if ($curlError) {
            throw new ApiException('CURL error: ' . $curlError);
        }
        
        // Log response if debug is enabled
        if ($this->debug && function_exists('wc_get_logger')) {
            $logger = wc_get_logger();
            $context = array('source' => 'lastmily-api');
            $logger->debug("API Response - Status: $httpCode", $context);
        }
        
        // Handle HTTP errors
        if ($httpCode >= 400) {
            $errorData = json_decode($response, true);
            $message = isset($errorData['message']) ? $errorData['message'] : "HTTP Error $httpCode";
            throw new ApiException($message, $httpCode);
        }
        
        // Parse response
        if (empty($response)) {
            return array();
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException('Invalid JSON response: ' . json_last_error_msg());
        }
        
        return $data;
    }
    
    /**
     * Set debug mode
     */
    public function setDebug(bool $debug): void
    {
        $this->debug = $debug;
    }
    
    /**
     * Get the authenticator instance
     */
    public function getAuthenticator(): Authenticator
    {
        return $this->authenticator;
    }
}