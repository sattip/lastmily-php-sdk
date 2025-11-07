<?php

namespace LastMily\ApiClient\Endpoints;

use LastMily\ApiClient\Client;

/**
 * Project endpoint handler
 */
class ProjectEndpoint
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
     * List all projects
     *
     * @param array $filters
     * @return array
     */
    public function list(array $filters = []): array
    {
        return $this->client->request('GET', '/projects', [], $filters);
    }
    
    /**
     * Get project details
     *
     * @param string $projectId
     * @return array
     */
    public function get(string $projectId): array
    {
        return $this->client->request('GET', '/projects', [], ['id' => $projectId]);
    }
    
    /**
     * Create a new project
     *
     * @param array $data
     * @return array
     */
    public function create(array $data): array
    {
        return $this->client->request('POST', '/projects', $data);
    }
    
    /**
     * Get project problems/issues
     *
     * @param string $projectId
     * @param array $filters
     * @return array
     */
    public function getProblems(string $projectId, array $filters = []): array
    {
        $query = array_merge(['project_id' => $projectId], $filters);
        return $this->client->request('GET', '/project-problems', [], $query);
    }
    
    /**
     * Report a project problem
     *
     * @param string $projectId
     * @param array $problemData
     * @return array
     */
    public function reportProblem(string $projectId, array $problemData): array
    {
        $data = array_merge(['project_id' => $projectId], $problemData);
        return $this->client->request('POST', '/project-problems', $data);
    }
    
    /**
     * Update project problem status
     *
     * @param string $problemId
     * @param string $status
     * @param array $additionalData
     * @return array
     */
    public function updateProblemStatus(string $problemId, string $status, array $additionalData = []): array
    {
        $data = array_merge([
            'problem_id' => $problemId,
            'status' => $status,
        ], $additionalData);
        
        return $this->client->request('PUT', '/project-problems', $data);
    }
}