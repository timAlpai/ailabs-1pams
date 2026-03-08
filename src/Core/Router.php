<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Response;

/**
 * Router Class
 * 
 * Handles HTTP request routing to controllers
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];

    /**
     * Register GET route
     */
    public function get(string $path, callable $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * Register POST route
     */
    public function post(string $path, callable $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * Register PUT route
     */
    public function put(string $path, callable $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $path, $handler, $middleware);
    }

    /**
     * Register DELETE route
     */
    public function delete(string $path, callable $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    /**
     * Register PATCH route
     */
    public function patch(string $path, callable $handler, array $middleware = []): self
    {
        return $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    /**
     * Add route to collection
     */
    private function addRoute(string $method, string $path, callable $handler, array $middleware): self
    {
        $this->routes[$method][$path] = [
            'handler' => $handler,
            'middleware' => $middleware,
        ];
        return $this;
    }

    /**
     * Add middleware for all routes
     */
    public function middleware(callable $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * Dispatch request to appropriate handler
     */
    public function dispatch(string $method, string $uri): Response
    {
        // Normalize URI
        $uri = rtrim($uri, '/') ?: '/';
        
        // Override method for _method input
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        // Find matching route
        $route = $this->findRoute($method, $uri);
        
        if (!$route) {
            return new Response(404, ['Content-Type' => 'text/html'], 
                App::getInstance()->getTwig()->render('errors/404.html.twig'));
        }

        // Extract parameters
        $params = $this->extractParams($route['pattern'], $uri);
        
        // Run global middleware
        foreach ($this->middlewares as $middleware) {
            $response = $middleware($_REQUEST);
            if ($response instanceof Response) {
                return $response;
            }
        }

        // Run route middleware
        foreach ($route['middleware'] as $middleware) {
            $response = $middleware($_REQUEST);
            if ($response instanceof Response) {
                return $response;
            }
        }

        // Call handler
        return call_user_func_array($route['handler'], $params);
    }

    /**
     * Find matching route
     */
    private function findRoute(string $method, string $uri): ?array
    {
        if (!isset($this->routes[$method])) {
            return null;
        }

        foreach ($this->routes[$method] as $path => $route) {
            $pattern = $this->pathToRegex($path);
            
            if (preg_match($pattern, $uri)) {
                return [
                    'handler' => $route['handler'],
                    'middleware' => $route['middleware'] ?? [],
                    'pattern' => $pattern,
                    'path' => $path,
                ];
            }
        }

        return null;
    }

    /**
     * Convert path pattern to regex
     * 
     * Examples:
     * /users/{id} → /^\/users\/([^\/]+)$/
     * /posts/{slug}/comments → /^\/posts\/([^\/]+)\/comments$/
     */
    private function pathToRegex(string $path): string
    {
        // Replace {param} with regex pattern
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '([^\/]+)', $path);
        
        // Escape forward slashes
        $pattern = str_replace('/', '\/', $pattern);
        
        // Add anchors
        return '/^' . $pattern . '$/';
    }

    /**
     * Extract parameters from URI
     */
    private function extractParams(string $pattern, string $uri): array
    {
        preg_match($pattern, $uri, $matches);
        
        // Remove first match (full string)
        array_shift($matches);
        
        return $matches;
    }

    /**
     * Generate URL for named route
     */
    public function url(string $path, array $params = []): string
    {
        if (empty($params)) {
            return $path;
        }

        $url = $path;
        foreach ($params as $key => $value) {
            $url = str_replace("{{$key}}", (string)$value, $url);
        }

        return $url;
    }

    /**
     * Redirect helper
     */
    public static function redirect(string $url, int $status = 302): Response
    {
        return new Response($status, ['Location' => $url], '');
    }
}