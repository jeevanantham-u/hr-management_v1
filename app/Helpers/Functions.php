<?php

// Global helper functions

if (!function_exists('app')) {
    /**
     * Get application instance or retrieve a service from the container
     */
    function app($key = null, $value = null)
    {
        static $services = [];

        if ($key === null) {
            return $services;
        }

        if ($value !== null) {
            $services[$key] = $value;
            return null;
        }

        return $services[$key] ?? null;
    }
}

if (!function_exists('auth_user')) {
    /**
     * Get authenticated user from the request
     */
    function auth_user()
    {
        return $_SERVER['AUTH_USER'] ?? null;
    }
}

if (!function_exists('response')) {
    /**
     * Send JSON response
     */
    function response(array $data, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($data);
        exit;
    }
}

if (!function_exists('dd')) {
    /**
     * Dump and die - useful for debugging
     */
    function dd($data): void
    {
        echo "<pre>";
        var_dump($data);
        echo "</pre>";
        die;
    }
}

if (!function_exists('logger')) {
    /**
     * Log messages to file
     */
    function logger($message, $level = 'info'): void
    {
        $logDir = __DIR__ . '/../storage/logs';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . '/' . date('Y-m-d') . '.log';
        $timestamp = date('Y-m-d H:i:s');

        $logMessage = "[$timestamp] [$level] $message" . PHP_EOL;

        file_put_contents($logFile, $logMessage, FILE_APPEND);
    }
}

if (!function_exists('env')) {
    /**
     * Get environment variable
     */
    function env(string $key, $default = null)
    {
        return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
}

if (!function_exists('hash_password')) {
    /**
     * Hash a password
     */
    function hash_password(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }
}

if (!function_exists('verify_password')) {
    /**
     * Verify a password against a hash
     */
    function verify_password(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}

if (!function_exists('base_path')) {
    /**
     * Get base application path
     */
    function base_path(string $path = ''): string
    {
        return __DIR__ . '/../../' . $path;
    }
}

if (!function_exists('config')) {
    /**
     * Get configuration value
     */
    function config(string $key, $default = null)
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);
        $configPath = base_path("config/$file.php");

        if (!file_exists($configPath)) {
            return $default;
        }

        $config = require $configPath;

        foreach ($parts as $part) {
            $config = $config[$part] ?? $default;
        }

        return $config;
    }
}

if (!function_exists('asset')) {
    /**
     * Generate asset URL
     */
    function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('route')) {
    /**
     * Generate route URL
     */
    function route(string $name, array $params = []): string
    {
        // Simple route URL generation
        return '/' . $name . (empty($params) ? '' : '/' . implode('/', $params));
    }
}

if (!function_exists('json_response')) {
    /**
     * Send JSON response with standard format
     */
    function json_response(bool $success, string $message = '', $data = null, int $statusCode = 200): void
    {
        http_response_code($statusCode);

        $response = [
            'success' => $success,
            'message' => $message
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        echo json_encode($response);
        exit;
    }
}

if (!function_exists('now')) {
    /**
     * Get current timestamp
     */
    function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}

if (!function_exists('today')) {
    /**
     * Get today's date
     */
    function today(): string
    {
        return date('Y-m-d');
    }
}
