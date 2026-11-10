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
        $request = new Request();
        $uri = $request->getPath();
        if ($uri === '//') $uri = '/';

        $matchedRoute = null;
        $routeParams = [];

        foreach (self::$routes[$method] ?? [] as $routePath => $route) {
            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $routePath);
            $pattern = "#^" . $pattern . "$#";

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $matchedRoute = $route;
                $routeParams = $matches;
                break;
            }
        }

        if ($matchedRoute) {
            // Run Middlewares
            foreach ($matchedRoute['middlewares'] as $middleware) {
                $mwInstance = new $middleware();
                if (method_exists($mwInstance, 'handle')) {
                    $mwInstance->handle();
                }
            }

            $handler = $matchedRoute['handler'];
            
            // Model Binding Resolution
            $resolvedParams = [];
            foreach ($routeParams as $param) {
                // If parameter is numeric and we have controller method reflection or naming convention
                $resolvedParams[] = $param;
            }

            if (is_array($handler)) {
                $controllerClass = $handler[0];
                $action = $handler[1];
                $controller = new $controllerClass();
                
                // Reflection for Model Binding
                $refMethod = new \ReflectionMethod($controller, $action);
                $finalArgs = [];
                $paramIndex = 0;

                foreach ($refMethod->getParameters() as $parameter) {
                    $type = $parameter->getType();
                    if ($type && !$type->isBuiltin()) {
                        $modelClass = $type->getName();
                        if (is_subclass_of($modelClass, Model::class)) {
                            $id = $routeParams[$paramIndex++] ?? null;
                            $modelInstance = $id ? $modelClass::find($id) : null;
                            $finalArgs[] = $modelInstance;
                            continue;
                        }
                    }
                    $finalArgs[] = $routeParams[$paramIndex++] ?? null;
                }

                call_user_func_array([$controller, $action], $finalArgs);
            } elseif (is_callable($handler)) {
                call_user_func_array($handler, $routeParams);
            }
        } else {
            http_response_code(404);
            echo "404 Not Found";
        }
    }
}
