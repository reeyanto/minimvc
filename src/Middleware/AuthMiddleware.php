<?php
namespace MiniMvc\Middleware;

class AuthMiddleware {
    public function handle(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Location: /login');
            exit;
        }
    }
}