<?php
namespace MiniMvc\Cores;

class Router {
    private static array $routes = [];

    public static function get(string $path, $handler, array $middlewares = []): void {
        self::add('GET', $path, $handler, $middlewares);
    }

    public static function post(string $path, $handler, array $middlewares = []): void {
        self::add('POST', $path, $handler, $middlewares);
    }

    /** Sejak v1.4.0: REST verbs penuh (PUT/PATCH/DELETE). */
    public static function put(string $path, $handler, array $middlewares = []): void {
        self::add('PUT', $path, $handler, $middlewares);
    }

    public static function patch(string $path, $handler, array $middlewares = []): void {
        self::add('PATCH', $path, $handler, $middlewares);
    }

    public static function delete(string $path, $handler, array $middlewares = []): void {
        self::add('DELETE', $path, $handler, $middlewares);
    }

    private static function add(string $method, string $path, $handler, array $middlewares): void {
        self::$routes[$method][$path] = ['handler' => $handler, 'middlewares' => $middlewares];
    }

    public static function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD'];
        $request = new Request();
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        if ($scriptName !== '/' && str_starts_with($uri, $scriptName)) {
            $uri = substr($uri, strlen($scriptName));
        }
        $uri = '/' . trim($uri, '/');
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
            foreach ($matchedRoute['middlewares'] as $middleware) {
                $mwInstance = new $middleware();
                if (method_exists($mwInstance, 'handle')) {
                    $mwInstance->handle();
                }
            }

            $handler = $matchedRoute['handler'];

            if (is_array($handler)) {
                $controllerClass = $handler[0];
                $action = $handler[1];
                $controller = new $controllerClass();
                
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
                    $paramType = $parameter->getType();

                    // Subclass Request (Form Request): di-instantiasi,
                    // divalidasi otomatis (422 + exit bila gagal), lalu di-inject.
                    if ($paramType && !$paramType->isBuiltin()
                        && is_subclass_of($paramType->getName(), Request::class)) {
                        $formRequestClass = $paramType->getName();
                        $formRequest = new $formRequestClass();
                        $formRequest->validateRequest();
                        $finalArgs[] = $formRequest;
                        continue;
                    }

                    // Core Request: di-inject apa adanya (tanpa validasi otomatis).
                    if ($paramType && $paramType->getName() === Request::class) {
                        $finalArgs[] = $request;
                        continue;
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
