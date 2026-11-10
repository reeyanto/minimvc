<?php
/**
 * MiniMVC - A Lightweight PHP MVC Framework
 */

require_once __DIR__ . '/../vendor/autoload.php';

use MiniMvc\Core\Router;

// Load routes
require_once __DIR__ . '/../routes/web.php';

// Dispatch router
Router::dispatch();
