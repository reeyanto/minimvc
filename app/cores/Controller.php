<?php
namespace MiniMvc\Cores;

abstract class Controller {
    protected function view(string $viewName, array $data = []): void {
        extract($data);
        // Project root: 5 level di atas app/cores saat terpasang sebagai
        // dependensi (vendor/<vendor>/<pkg>), atau 1 level untuk skeleton.
        $candidates = [
            __DIR__ . "/../../../../../app/views/",
            __DIR__ . "/../views/",
        ];
        $viewFile = null;
        foreach ($candidates as $dir) {
            if (file_exists($dir . $viewName . ".php")) { $viewFile = $dir . $viewName . ".php"; break; }
        }
        if ($viewFile !== null) {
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
