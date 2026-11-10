<?php
use MiniMvc\Core\Router;
use App\Controllers\HomeController;

Router::get('/', [HomeController::class, 'index']);
