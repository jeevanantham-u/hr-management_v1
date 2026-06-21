<?php

/**
 * HR Management System - Main Entry Point
 * This file bootstraps the application and handles all incoming requests
 */

// Define base path
define('BASE_PATH', dirname(__DIR__));

// Enable error reporting in development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Load environment variables
$envPath = BASE_PATH . '/.env';
if (file_exists($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Load composer autoloader
require BASE_PATH . '/vendor/autoload.php';

use App\Core\Database;
use App\Core\Request;
use App\Core\Router;
use App\Exceptions\ValidationException;
use App\Exceptions\UnauthorizedException;

// Set global error handler
set_exception_handler(function (Throwable $e) {
    http_response_code(500);

    // Log error
    logger($e->getMessage() . "\n" . $e->getTraceAsString(), 'error');

    // Check exception type and send appropriate response
    if ($e instanceof ValidationException) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'errors' => $e->errors()
        ]);
    } elseif ($e instanceof UnauthorizedException) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => getenv('APP_ENV') === 'production'
                ? 'An error occurred'
                : $e->getMessage()
        ]);
    }

    exit;
});

// Connect to database
try {
    $dbConfig = [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: 3306,
        'database' => getenv('DB_NAME') ?: 'hr_management',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: ''
    ];

    Database::connect($dbConfig);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    exit;
}

// Create request and router
$request = new Request();
app('request', $request);

$router = new Router($request);

// Load routes
require BASE_PATH . '/routes/api.php';

// Dispatch request
$router->dispatch();
