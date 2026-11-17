<?php
/**
 * MiniMVC Front Controller
 */

require_once __DIR__ . '/../vendor/autoload.php';

use MiniMvc\Cores\Router;

// Load application routes
require_once __DIR__ . '/../app/route.php';

Router::dispatch();
