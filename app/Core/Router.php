<?php

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $middleware = [];
    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function get(string $path, $handler): Router
    {
        $this->registerRoute('GET', $path, $handler);
        return $this;
    }

    public function post(string $path, $handler): Router
    {
        $this->registerRoute('POST', $path, $handler);
        return $this;
    }

    public function put(string $path, $handler): Router
    {
        $this->registerRoute('PUT', $path, $handler);
        return $this;
    }

    public function patch(string $path, $handler): Router
    {
        $this->registerRoute('PATCH', $path, $handler);
        return $this;
    }

    public function delete(string $path, $handler): Router
    {
        $this->registerRoute('DELETE', $path, $handler);
        return $this;
    }

    public function middleware(string|array $middleware): Router
    {
        $this->middleware = array_merge($this->middleware, (array)$middleware);
        return $this;
    }

    private function registerRoute(string $method, string $path, $handler): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $this->middleware
        ];
        $this->middleware = [];
    }

    public function dispatch()
    {
        $method = $this->request->method();
        $path = $this->request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = $this->pathToRegex($route['path']);

            if (preg_match($pattern, $path, $matches)) {
                // Remove the full match, keep only captured groups
                array_shift($matches);

                // Extract parameter names from route path
                preg_match_all('/\{(\w+)\}/', $route['path'], $paramNames);
                $paramNames = $paramNames[1] ?? [];

                // Create associative array of params
                $routeParams = array_combine($paramNames, array_values($matches)) ?: [];
                $this->request->setRouteParams($routeParams);

                // Execute middleware
                foreach ($route['middleware'] as $middlewareClass) {
                    $middleware = new $middlewareClass();
                    $response = $middleware->handle($this->request);
                    if ($response !== null) {
                        return $response;
                    }
                }

                // Execute handler
                return $this->executeHandler($route['handler']);
            }
        }

        // Route not found
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Route not found'
        ]);
        exit;
    }

    private function pathToRegex(string $path): string
    {
        $regex = preg_replace('/\{(\w+)\}/', '([^/]+)', $path);
        return '#^' . $regex . '$#';
    }

    private function executeHandler($handler)
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $controller = new $class();
            return $controller->$method($this->request);
        }

        if (is_callable($handler)) {
            return $handler($this->request);
        }

        throw new \Exception("Invalid route handler");
    }
}
