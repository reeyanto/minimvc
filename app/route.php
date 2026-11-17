<?php
use MiniMvc\Cores\Router;
use App\Controllers\HomeController;

Router::get('/', [HomeController::class, 'index']);
