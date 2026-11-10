# MiniMVC PHP Framework

<p align="center">
  <img src="minimvc.jpg" alt="MiniMVC Logo" width="200"/>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-0.1.0-blue.svg" alt="Version 0.1.0"/>
  <img src="https://img.shields.io/badge/license-MIT-green.svg" alt="License MIT"/>
</p>

**MiniMVC** adalah framework PHP ringan berarsitektur Model-View-Controller (MVC) buatan pengembang Indonesia yang dirancang cepat, elegan, dan siap diinstal melalui Composer.

## Fitur Utama
- **Arsitektur MVC**: Pemisahan tegas antara Controller, Model, dan View.
- **CLI Code Generator & Migration (`php mini`)**: Pembuatan Controller, Model, View, Middleware, Migration, serta perintah `migrate` dan `migrate:fresh`.
- **Request Validation**: Kelas `Request` lengkap dengan aturan validasi data masuk.
- **Model Binding**: Otomatis menginjeksikan instance Model berdasarkan parameter URL di Router.
- **Development Error Logging**: Pencatatan log error secara otomatis ke file `mini.log`.
- **Environment Configuration (`.env`)**: Pengaturan kredensial database yang aman via file `.env`.

---

## Panduan Instalasi

Ikuti langkah-langkah berikut untuk menginstal dan menjalankan proyek menggunakan **MiniMVC**:

### 1. Prasyarat Sistem
Pastikan komputer Anda telah terinstal:
- PHP >= 8.0 (dengan ekstensi PDO MySQL aktif)
- Composer
- MySQL / MariaDB

### 2. Instalasi via Composer
Buat proyek baru atau instal paket langsung ke dalam proyek Anda melalui Composer:
```bash
composer require reeyanto/minimvc
```

### 3. Konfigurasi Environment (`.env`)
Salin atau buat file `.env` di root direktori proyek Anda, lalu sesuaikan konfigurasi database Anda:
```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=minimvc_db
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Menjalankan Migrasi Database
Buat file migrasi dan jalankan perintah migrasi melalui CLI `php mini`:
```bash
# Membuat migrasi tabel users
php mini make:migration CreateUsersTable

# Menjalankan migrasi ke database
php mini migrate
```

### 5. Menjalankan Server Pengembangan
Jalankan server PHP bawaan untuk mencoba aplikasi:
```bash
php -S localhost:8000
```
Akses aplikasi melalui browser di alamat `http://localhost:8000`.

---

## CLI Commands (`php mini`)

```bash
# Membuat File Generator
php mini make:controller ProductController
php mini make:model Product
php mini make:view products/index
php mini make:middleware RoleMiddleware
php mini make:migration CreateUsersTable

# Menjalankan Migrasi Database
php mini migrate

# Migrasi Ulang (Drop semua tabel & jalankan ulang migrasi)
php mini migrate:fresh
```

---

## Konfigurasi Kredensial (`.env`)
Simpan kredensial database Anda di file `.env` pada root direktori:
```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=minimvc_db
DB_USERNAME=root
DB_PASSWORD=
```

---

## Panduan Penggunaan & CRUD

### 1. Request Validation & Input Handling
```php
use MiniMvc\Core\Request;

public function store(Request $request) {
    // Validasi data input
    $data = $request->validate([
        'name' => 'required|min:3',
        'email' => 'required|email'
    ]);

    // Ambil data tervalidasi
    $name = $request->input('name');
}
```

### 2. Model Binding pada Routing
```php
use MiniMvc\Core\Router;
use App\Controllers\UserController;
use App\Models\User;

// Parameter {user} otomatis dicari via User::find($id) dan diinjeksikan ke Controller
Router::get('/users/{user}', [UserController::class, 'show']);
```

### 3. Controller & Operasi CRUD Lengkap
```php
namespace App\Controllers;
use MiniMvc\Core\Controller;
use MiniMvc\Core\Request;
use App\Models\User;

class UserController extends Controller {
    public function index() {
        $users = User::all();
        $this->view('users/index', ['users' => $users]);
    }

    public function show(User $user) {
        $this->view('users/show', ['user' => $user]);
    }

    public function store(Request $request) {
        $data = $request->validate([
            'name' => 'required',
            'email' => 'required|email'
        ]);
        User::create($data);
        $this->redirect('/users');
    }

    public function update(Request $request, $id) {
        User::updateRecord($id, [
            'name' => $request->input('name'),
            'email' => $request->input('email')
        ]);
        $this->redirect('/users');
    }

    public function destroy($id) {
        User::destroy($id);
        $this->redirect('/users');
    }
}
```

### 4. Contoh File Migrasi Database
```php
<?php
use MiniMvc\Core\Migration;

class CreateUsersTable extends Migration {
    public function up(): void {
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;";
        $this->db->exec($sql);
    }

    public function down(): void {
        $this->db->exec("DROP TABLE IF EXISTS users;");
    }
}
```
