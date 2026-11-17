<?php
namespace App\Controllers;

use MiniMvc\Cores\Controller;

class HomeController extends Controller {
    public function index() {
        echo "<h1>Welcome to MiniMVC Framework 🚀</h1>";
        echo "<p>Your MVC structure with app/cores, app/controllers, app/model is working perfectly!</p>";
    }
}
