<?php

namespace App\Core;

class Request
{
    private array $queryParams = [];
    private array $bodyParams = [];
    private array $routeParams = [];
    private string $method;
    private string $path;
    private array $headers;

    public function __construct()
    {
        $this->method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Get the request path
        if (isset($_SERVER['PATH_INFO'])) {
            // PATH_INFO is set by Apache when using index.php rewriting
            $this->path = $_SERVER['PATH_INFO'];
        } else {
            // Fallback: parse REQUEST_URI
            $this->path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
            
            // Remove the base directory path (e.g., /hr-management/public)
            $scriptDir = dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php');
            if ($scriptDir !== '/' && str_starts_with($this->path, $scriptDir)) {
                $this->path = substr($this->path, strlen($scriptDir));
            }
        }
        
        // Remove index.php if it's at the start (shouldn't happen, but safety check)
        if (str_starts_with($this->path, '/index.php')) {
            $this->path = substr($this->path, 10); // strlen('/index.php') = 10
        }
        
        // Ensure path starts with /
        if (!str_starts_with($this->path, '/')) {
            $this->path = '/' . $this->path;
        }
        
        $this->headers = getallheaders() ?: [];
        $this->queryParams = $_GET ?? [];

        // Parse body params (JSON or form data)
        if (in_array($this->method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $contentType = $this->headers['Content-Type'] ?? '';

            if (str_contains($contentType, 'application/json')) {
                $input = file_get_contents('php://input');
                $this->bodyParams = json_decode($input, true) ?? [];
            } else {
                $this->bodyParams = $_POST ?? [];
            }
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function input(?string $key = null, $default = null)
    {
        $all = array_merge($this->queryParams, $this->bodyParams);

        if ($key === null) {
            return $all;
        }

        return $all[$key] ?? $default;
    }

    public function query(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->queryParams;
        }

        return $this->queryParams[$key] ?? $default;
    }

    public function body(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->bodyParams;
        }

        return $this->bodyParams[$key] ?? $default;
    }

    public function route(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->routeParams;
        }

        return $this->routeParams[$key] ?? $default;
    }

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function header(string $key, $default = null)
    {
        return $this->headers[$key] ?? $default;
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');

        if ($header && str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }

        return null;
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public function isJson(): bool
    {
        $contentType = $this->header('Content-Type', '');
        return str_contains($contentType, 'application/json');
    }
}
