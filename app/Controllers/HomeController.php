<?php
namespace App\Controllers;

use MiniMvc\Core\Controller;

class HomeController extends Controller {
    public function index() {
        echo "<h1>Welcome to MiniMVC Framework 🚀</h1>";
        echo "<p>Your project is successfully installed and running!</p>";
    }
}
