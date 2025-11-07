<?php

namespace LastMily\ApiClient\Resources;

use LastMily\ApiClient\Client;
use LastMily\ApiClient\Exceptions\ApiException;

/**
 * Projects Resource
 * 
 * Handles project-related operations
 */
class Projects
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
     * Get list of projects
     * 
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function list(array $params = []): array
    {
        return $this->client->request('GET', '/projects', $params);
    }
    
    /**
     * Get project details
     * 
     * @param string $projectId
     * @return array
     * @throws ApiException
     */
    public function get(string $projectId): array
    {
        return $this->client->request('GET', "/projects/{$projectId}");
    }
    
    /**
     * Create a new project
     * 
     * @param array $data Project data
     * @return array
     * @throws ApiException
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/projects', $data);
    }
    
    /**
     * Update project
     * 
     * @param string $projectId
     * @param array $data
     * @return array
     * @throws ApiException
     */
    public function update(string $projectId, array $data): array
    {
        return $this->client->request('PUT', "/projects/{$projectId}", $data);
    }
    
    /**
     * Get project problems
     * 
     * @param string $projectId
     * @param array $params Query parameters
     * @return array
     * @throws ApiException
     */
    public function getProblems(string $projectId = null, array $params = []): array
    {
        $endpoint = '/project-problems';
        if ($projectId) {
            $params['project_id'] = $projectId;
        }
        return $this->client->request('GET', $endpoint, $params);
    }
    
    /**
     * Report a project problem
     * 
     * @param array $data Problem data
     * @return array
     * @throws ApiException
     */
    public function reportProblem(array $data): array
    {
        return $this->client->request('POST', '/project-problems', $data);
    }
    
    /**
     * Update problem status
     * 
     * @param string $problemId
     * @param string $status
     * @param array $data Additional data
     * @return array
     * @throws ApiException
     */
    public function updateProblemStatus(string $problemId, string $status, array $data = []): array
    {
        $payload = array_merge([
            'status' => $status,
        ], $data);
        
        return $this->client->request('PUT', "/project-problems/{$problemId}", $payload);
    }
    
    /**
     * Get project statistics
     * 
     * @param string $projectId
     * @param array $params Date range and filters
     * @return array
     * @throws ApiException
     */
    public function getStatistics(string $projectId, array $params = []): array
    {
        return $this->client->request('GET', "/projects/{$projectId}/statistics", $params);
    }
    
    /**
     * Get project settings
     * 
     * @param string $projectId
     * @return array
     * @throws ApiException
     */
    public function getSettings(string $projectId): array
    {
        return $this->client->request('GET', "/projects/{$projectId}/settings");
    }
    
    /**
     * Update project settings
     * 
     * @param string $projectId
     * @param array $settings
     * @return array
     * @throws ApiException
     */
    public function updateSettings(string $projectId, array $settings): array
    {
        return $this->client->request('PUT', "/projects/{$projectId}/settings", $settings);
    }
}