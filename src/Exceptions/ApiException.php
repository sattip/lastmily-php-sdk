<?php

namespace LastMily\ApiClient\Exceptions;

use Exception;
use Throwable;

/**
 * LastMily API Exception
 * 
 * Base exception class for API errors
 */
class ApiException extends Exception
{
    /**
     * @var array
     */
    private $errorData;
    
    /**
     * Constructor
     * 
     * @param string $message
     * @param int $code
     * @param Throwable|null $previous
     * @param array $errorData Additional error data from API response
     */
    public function __construct(string $message = "", int $code = 0, ?Throwable $previous = null, array $errorData = [])
    {
        parent::__construct($message, $code, $previous);
        $this->errorData = $errorData;
    }
    
    /**
     * Get error data from API response
     * 
     * @return array
     */
    public function getErrorData(): array
    {
        return $this->errorData;
    }
    
    /**
     * Check if this is an authentication error
     * 
     * @return bool
     */
    public function isAuthenticationError(): bool
    {
        return $this->getCode() === 401;
    }
    
    /**
     * Check if this is a validation error
     * 
     * @return bool
     */
    public function isValidationError(): bool
    {
        return $this->getCode() === 422;
    }
    
    /**
     * Check if this is a rate limit error
     * 
     * @return bool
     */
    public function isRateLimitError(): bool
    {
        return $this->getCode() === 429;
    }
    
    /**
     * Get validation errors if available
     * 
     * @return array
     */
    public function getValidationErrors(): array
    {
        if ($this->isValidationError() && isset($this->errorData['errors'])) {
            return $this->errorData['errors'];
        }
        return [];
    }
}