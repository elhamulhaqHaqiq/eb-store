<?php
namespace App\Core;

final class Router
{
    /** @var array<int, array{0:string,1:string,2:mixed}> */
    private array $routes = [];

    public function get(string $pattern, $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, $handler): void
    {
        $re = preg_replace_callback('/\{(\w+)(?::([^}]+))?\}/', function ($m) {
            return '(' . ($m[2] ?? '[^/]+') . ')';
        }, $pattern);
        $this->routes[] = [$method, '#^' . $re . '$#u', $handler];
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();
        foreach ($this->routes as [$m, $re, $handler]) {
            if ($m !== $method || !preg_match($re, $path, $matches)) {
                continue;
            }
            array_shift($matches);
            if (is_array($handler)) {
                [$class, $action] = $handler;
                (new $class())->$action(...$matches);
            } else {
                $handler(...$matches);
            }
            return;
        }
        Response::abort(404);
    }
}
