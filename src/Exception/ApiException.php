<?php

namespace LastMily\ApiClient\Exception;

/**
 * API Exception class
 */
class ApiException extends \Exception
{
    /**
     * @var int
     */
    private $statusCode;
    
    /**
     * @var array|null
     */
    private $responseData;
    
    /**
     * Constructor
     *
     * @param string $message
     * @param int $statusCode
     * @param \Throwable|null $previous
     * @param array|null $responseData
     */
    public function __construct(string $message, int $statusCode = 0, \Throwable $previous = null, ?array $responseData = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->responseData = $responseData;
    }
    
    /**
     * Get HTTP status code
     *
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    
    /**
     * Get response data if available
     *
     * @return array|null
     */
    public function getResponseData(): ?array
    {
        return $this->responseData;
    }
    
    /**
     * Check if error is authentication related
     *
     * @return bool
     */
    public function isAuthenticationError(): bool
    {
        return $this->statusCode === 401;
    }
    
    /**
     * Check if error is validation related
     *
     * @return bool
     */
    public function isValidationError(): bool
    {
        return $this->statusCode === 400 || $this->statusCode === 422;
    }
    
    /**
     * Check if error is server error
     *
     * @return bool
     */
    public function isServerError(): bool
    {
        return $this->statusCode >= 500;
    }
}