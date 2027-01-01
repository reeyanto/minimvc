<?php
namespace MiniMvc\Cores;

abstract class Controller {
    protected function view(string $viewName, array $data = []): void {
        extract($data);
        $viewFile = __DIR__ . "/../views/" . $viewName . ".php";
        if (file_exists($viewFile)) {
            require_once $viewFile;
        } else {
            throw new \RuntimeException("View [$viewName] not found.");
        }
    }

    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $url): void {
        header("Location: $url");
        exit;
    }

    protected function flash(string $key, $value): void {
        (new Request())->flash($key, $value);
    }

    protected function getFlash(string $key, $default = null) {
        return (new Request())->getFlash($key, $default);
    }
}
