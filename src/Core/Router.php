<?php
namespace MiniMvc\Core;

class Router {
    private static array $routes = [];

    public static function get(string $path, $handler, array $middlewares = []): void {
        self::$routes['GET'][$path] = ['handler' => $handler, 'middlewares' => $middlewares];
    }

    public static function post(string $path, $handler, array $middlewares = []): void {
        self::$routes['POST'][$path] = ['handler' => $handler, 'middlewares' => $middlewares];
    }

    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptName !== '/' && str_starts_with($uri, $scriptName)) {
            $uri = substr($uri, strlen($scriptName));
        }
        $uri = '/' . trim($uri, '/');
        if ($uri === '//') $uri = '/';

        if (isset(self::$routes[$method][$uri])) {
            $route = self::$routes[$method][$uri];
            
            // Run Middlewares
            foreach ($route['middlewares'] as $middleware) {
                $mwInstance = new $middleware();
                if (method_exists($mwInstance, 'handle')) {
                    $mwInstance->handle();
                }
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                $controller = new $handler[0]();
                $action = $handler[1];
                $controller->$action();
            } elseif (is_callable($handler)) {
                $handler();
            }
        } else {
            http_response_code(404);
            echo "404 Not Found";
        }
    }
}