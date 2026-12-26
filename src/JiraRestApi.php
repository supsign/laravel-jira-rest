<?php

namespace Supsign\LaravelJiraRest;

use Supsign\Laravel\BaseApi;

class JiraRestApi extends BaseApi
{
	protected int $maxResults = 5000;

	public function __construct() 
	{
		$this->clientId = env('JIRA_REST_LOGIN');
		$this->clientSecret = env('JIRA_REST_PASSWORD');
		$this->baseUrl = env('JIRA_REST_URL');

		return $this->useBasicAuth();
	}

	/**
	 * Legt einen Vorgang an (POST issue). Antwort mit id, key und self.
	 * Die Beschreibung erwartet die REST-API v3 als Atlassian Document Format.
	 */
	public function createIssue(array $fields): object
	{
		return $this->makeCall('issue', ['fields' => $fields], 'post');
	}

	public function getIssues($depaginate = true): array
	{
		$endpoint = 'search/jql';
		$requestData = [
			'fields' => '*all',
			'nextPageToken' => null,
			'maxResults' => $this->maxResults,
			'jql' => 'priority >= Lowest ORDER BY updated DESC'
		];

		if ($depaginate) {
			return $this->depaginate($endpoint, $requestData);
		}

		return $this->makeCall($endpoint, $requestData)->issues;
	}

    protected function depaginate(string $endpoint, array|object $requestData = [], string $requestMethod = 'get'): array|object
    {
        $result = parent::makeCall($endpoint, $requestData, $requestMethod);
        $items = $result->issues;

        while (!empty($result->nextPageToken)) {
        	$requestData['nextPageToken'] = $result->nextPageToken;
        	$result = $this->makeCall($endpoint, $requestData, $requestMethod);

        	$items = array_merge(
        		$items,
        		$result->issues,
        	);
        }

        return $items;
    }
}