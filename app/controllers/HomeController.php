<?php
namespace App\Controllers;

use MiniMvc\Cores\Controller;

class HomeController extends Controller {
    public function index() {
        $version = '1.0.0';
        $composerPath = __DIR__ . '/../../composer.json';
        if (file_exists($composerPath)) {
            $composer = json_decode((string) file_get_contents($composerPath), true);
            $version = $composer['version'] ?? $version;
        }

        $this->view('welcome', ['version' => $version]);
    }
}
