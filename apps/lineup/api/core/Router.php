<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function put(string $path, callable $handler): void
    {
        $this->add('PUT', $path, $handler);
    }

    public function delete(string $path, callable $handler): void
    {
        $this->add('DELETE', $path, $handler);
    }

    private function add(
        string $method,
        string $path,
        callable $handler
    ): void {
        $segments = explode('/', trim($path, '/'));
        $parameters = [];

        $pattern = array_map(
            function ($segment) use (&$parameters) {
                if (preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $matches)) {
                    $parameters[] = $matches[1];
                    return '([^/]+)';
                }

                return preg_quote($segment, '#');
            },
            $segments
        );

        $this->routes[] = [
            'method' => $method,
            'pattern' => '#^/' . implode('/', $pattern) . '/?$#',
            'parameters' => $parameters,
            'handler' => $handler
        ];
    }

    public function dispatch(string $basePath = ''): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        $requestPath = parse_url(
            $_SERVER['REQUEST_URI'] ?? '/',
            PHP_URL_PATH
        );

        $requestPath = '/' . ltrim($requestPath ?: '/', '/');

        // Remove the website's base path, including /api.
        $basePath = rtrim($basePath, '/');

        if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
            $requestPath = substr($requestPath, strlen($basePath));
        }

        $requestPath = '/' . trim($requestPath, '/');

        if ($requestPath === '//') {
            $requestPath = '/';
        }

        $pathMatched = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $requestPath, $matches)) {
                continue;
            }

            $pathMatched = true;

            if ($route['method'] !== $method) {
                continue;
            }

            array_shift($matches);

            $params = [];

            foreach ($route['parameters'] as $index => $name) {
                $params[$name] = rawurldecode($matches[$index]);
            }

            call_user_func($route['handler'], $params);
            return;
        }

        if ($pathMatched) {
            Response::error(
                'METHOD_NOT_ALLOWED',
                'The HTTP method is not supported for this endpoint.',
                405
            );
        }

        Response::error(
            'NOT_FOUND',
            'The requested API endpoint does not exist.',
            404
        );
    }
}
