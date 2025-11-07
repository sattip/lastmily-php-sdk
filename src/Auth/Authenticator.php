<?php

namespace LastMily\ApiClient\Auth;

/**
 * LastMily API Authenticator
 * 
 * Handles HMAC-SHA256 signature generation for API authentication
 * Based on the LastMily External API documentation
 */
class Authenticator
{
    /**
     * @var string
     */
    private $clientId;
    
    /**
     * @var string
     */
    private $clientSecret;
    
    /**
     * Constructor
     * 
     * @param string $clientId
     * @param string $clientSecret
     */
    public function __construct(string $clientId, string $clientSecret)
    {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
    }
    
    /**
     * Generate authentication headers for a request
     * 
     * @param string|null $body JSON body of the request (null for GET requests)
     * @return array Headers array with Authorization, x-time, and x-sign
     */
    public function getAuthHeaders(?string $body = null): array
    {
        $timestamp = (string) time();
        $signature = $this->generateSignature($timestamp, $body);
        
        return [
            'Authorization' => 'Bearer ' . $this->clientId,
            'x-time' => $timestamp,
            'x-sign' => $signature,
        ];
    }
    
    /**
     * Generate HMAC-SHA256 signature
     * 
     * @param string $timestamp Unix timestamp
     * @param string|null $body Request body (JSON string)
     * @return string Hex-encoded signature
     */
    private function generateSignature(string $timestamp, ?string $body = null): string
    {
        // Build the string to be hashed
        $stringToBeHashed = $this->clientId . $timestamp;
        
        // If there's a body, base64 encode it and append
        if (!empty($body)) {
            $stringToBeHashed .= base64_encode($body);
        }
        
        // Generate HMAC-SHA256 signature
        $signature = hash_hmac('sha256', $stringToBeHashed, $this->clientSecret);
        
        return $signature;
    }
    
    /**
     * Verify a signature (useful for webhook validation)
     * 
     * @param string $signature The signature to verify
     * @param string $timestamp The timestamp used
     * @param string|null $body The request body
     * @return bool True if signature is valid
     */
    public function verifySignature(string $signature, string $timestamp, ?string $body = null): bool
    {
        $expectedSignature = $this->generateSignature($timestamp, $body);
        return hash_equals($expectedSignature, $signature);
    }
    
    /**
     * Get the client ID
     * 
     * @return string
     */
    public function getClientId(): string
    {
        return $this->clientId;
    }
}