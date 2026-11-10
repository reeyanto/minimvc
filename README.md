# MiniMVC PHP Framework

<p align="center">
  <img src="minimvc.jpg" alt="MiniMVC Logo" width="200"/>
</p>

**MiniMVC** adalah framework PHP ringan berarsitektur Model-View-Controller (MVC) buatan pengembang Indonesia yang dirancang cepat, elegan, dan siap diinstal melalui Composer.

## Fitur Utama
- **Arsitektur MVC**: Pemisahan tegas antara Controller, Model, dan View.
- **CLI Code Generator**: Fitur pembuat Controller, Model, View, dan Middleware secara instan via terminal (`php mini`).
- **Query Builder & ORM**: Mendukung operasi database MySQL/MariaDB dengan fluent query builder serta relasi model (`hasOne`, `hasMany`, `belongsTo`).
- **Middleware Support**: Sistem middleware siap pakai (seperti `AuthMiddleware` untuk autentikasi).
- **Auto Migration**: Sistem migrasi skema tabel database otomatis.

---

## CLI Code Generator (`php mini`)

MiniMVC menyediakan tool CLI untuk mempercepat proses pembuatan file boilerplate:

```bash
# Membuat Controller baru di src/Controllers/
php mini make:controller ProductController

# Membuat Model baru di src/Models/
php mini make:model Product

# Membuat View baru di views/
php mini make:view products/index

# Membuat Middleware baru di src/Middleware/
php mini make:middleware RoleMiddleware

# Membuat Migration baru di database/migrations/
php mini make:migration CreateUsersTable

# Menjalankan Migrasi Database
php mini migrate
```

---

## Instalasi via Composer

Tambahkan repository ke `composer.json` proyek Anda atau instal langsung:
```bash
composer require reeyanto/minimvc
```

---

## Panduan Penggunaan & CRUD

### 1. Koneksi Database (`config/database.php`)
```php
use MiniMvc\Core\Database;

$dbConfig = [
    'host' => 'localhost',
    'database' => 'tokodb',
    'username' => 'root',
    'password' => ''
];
$db = Database::getInstance($dbConfig);
```

### 2. Membuat Model & Relasi
```php
namespace App\Models;
use MiniMvc\Core\Model;

class User extends Model {
    protected static string $table = 'users';

    public function posts() {
        return self::hasMany(Post::class, 'user_id');
    }
}
```

### 3. Membuat Controller & Operasi CRUD Lengkap
```php
namespace App\Controllers;
use MiniMvc\Core\Controller;
use App\Models\User;

class UserController extends Controller {
    // 1. Ambil Semua Data (Read All)
    public function index() {
        $users = User::all();
        $this->view('users/index', ['users' => $users]);
    }

    // 2. Ambil Satu Data Berdasarkan ID (Read Single)
    public function show($id) {
        $user = User::find($id);
        $this->view('users/show', ['user' => $user]);
    }

    // 3. Tambah Data Baru (Create)
    public function store() {
        User::create([
            'name' => $_POST['name'],
            'email' => $_POST['email']
        ]);
        $this->redirect('/users');
    }

    // 4. Update / Edit Data (Update)
    public function update($id) {
        User::updateRecord($id, [
            'name' => $_POST['name'],
            'email' => $_POST['email']
        ]);
        $this->redirect('/users');
    }

    // 5. Hapus Data (Delete)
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

### 5. Routing & Middleware
```php
use MiniMvc\Core\Router;
use App\Controllers\UserController;
use MiniMvc\Middleware\AuthMiddleware;

Router::get('/users', [UserController::class, 'index'], [AuthMiddleware::class]);
Router::post('/users', [UserController::class, 'store']);
Router::post('/users/update/{id}', [UserController::class, 'update']);
Router::post('/users/delete/{id}', [UserController::class, 'destroy']);
```
