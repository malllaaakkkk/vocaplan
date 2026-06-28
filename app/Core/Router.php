<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, path: string, handler: callable|array, middleware: array<int, string>}> */
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, callable|array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    private function add(string $method, string $path, callable|array $handler, array $middleware): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $this->normalize($path),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($_POST['_method'] ?? $method);
        $path = $this->normalize($path);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }

            $this->runMiddleware($route['middleware'], str_starts_with($path, '/api'));
            $handler = $route['handler'];

            if (is_array($handler) && is_string($handler[0])) {
                $handler[0] = new $handler[0]();
            }

            call_user_func_array($handler, $params);
            return;
        }

        http_response_code(404);
        if (str_starts_with($path, '/api')) {
            header('Content-Type: application/json');
            echo json_encode(['message' => 'Route not found.']);
            return;
        }

        echo '<h1>404</h1><p>Route not found.</p>';
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    /** @return array<int, string>|null */
    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $match): string {
            return '(?P<' . $match[1] . '>[^/]+)';
        }, $pattern);

        if (! preg_match('#^' . $regex . '$#', $path, $matches)) {
            return null;
        }

        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[] = $value;
            }
        }

        return $params;
    }

    private function runMiddleware(array $middleware, bool $json): void
    {
        foreach ($middleware as $name) {
            if ($name === 'auth') {
                Auth::requireLogin($json);
            }

            if ($name === 'verified') {
                Auth::requireVerified($json);
            }

            if ($name === 'guest' && Auth::check()) {
                redirect('/');
            }
        }
    }
}
