<?php

namespace App\Http;


class HttpClient
{
    private int $statusCode = 0;
    private string $lastError = '';


    public function get(string $url, array $params = []): string|false
    {

        $this->lastError = '';
        $this->statusCode = 0;

        if (!$this->validateUrl($url)) {
            $this->lastError = "Invalid URL format";
            $this->statusCode = 0;
            return false;
        }

        $fullUrl = $this->buildUrl($url, $params);
        return $this->simulateHttpRequest($fullUrl);
    }


    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    private function validateUrl(string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }


    private function buildUrl(string $url, array $params): string
    {
        if (empty($params)) {
            return $url;
        }

        $parsedUrl = parse_url($url);
        $query = [];

        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $query);
        }

        $query = array_merge($query, $params);

        $scheme = $parsedUrl['scheme'] ?? 'http';
        $host = $parsedUrl['host'] ?? '';
        $path = $parsedUrl['path'] ?? '/';

        $newUrl = $scheme . '://' . $host . $path;

        if (!empty($query)) {
            $newUrl .= '?' . http_build_query($query);
        }

        if (isset($parsedUrl['fragment'])) {
            $newUrl .= '#' . $parsedUrl['fragment'];
        }

        return $newUrl;
    }


    public function parseUrlParams(string $url): array
    {
        $params = [];
        $parsedUrl = parse_url($url);

        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $params);
        }

        return $params;
    }


    private function simulateHttpRequest(string $url): string|false
    {
        if (strpos($url, 'error') !== false) {
            $this->statusCode = 500;
            $this->lastError = 'Internal Server Error';
            return false;
        }

        if (strpos($url, 'notfound') !== false) {
            $this->statusCode = 404;
            return 'Not Found';
        }

        if (strpos($url, 'timeout') !== false) {
            $this->statusCode = 0;
            $this->lastError = 'Connection timeout';
            return false;
        }

        $this->statusCode = 200;
        return 'Success response from: ' . $url;
    }


    public function isSecureUrl(string $url): bool
    {
        $parsedUrl = parse_url($url);
        return isset($parsedUrl['scheme']) && $parsedUrl['scheme'] === 'https';
    }
}