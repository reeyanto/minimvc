# MiniMVC PHP Framework

<p align="center">
  <img src="minimvc.jpg" alt="MiniMVC Logo" width="200"/>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-0.1.1-blue.svg" alt="Version 0.1.1"/>
  <img src="https://img.shields.io/badge/license-MIT-green.svg" alt="License MIT"/>
</p>

**MiniMVC** adalah framework PHP ringan berarsitektur Model-View-Controller (MVC) buatan pengembang Indonesia yang dirancang cepat, elegan, dan siap digunakan melalui perintah `composer create-project`.

## Fitur Utama
- **Arsitektur MVC**: Pemisahan tegas antara Controller, Model, dan View.
- **CLI Code Generator & Migration (`php mini`)**: Pembuatan Controller, Model, View, Middleware, Migration, serta perintah `migrate` dan `migrate:fresh`.
- **Request Validation**: Kelas `Request` lengkap dengan aturan validasi data masuk.
- **Model Binding**: Otomatis menginjeksikan instance Model berdasarkan parameter URL di Router.
- **Development Error Logging**: Pencatatan log error secara otomatis ke file `mini.log`.
- **Environment Configuration (`.env`)**: Pengaturan kredensial database yang aman via file `.env`.

---

## Panduan Instalasi (Create Project)

Anda dapat membuat proyek baru menggunakan **MiniMVC** langsung melalui Composer:

```bash
composer create-project reeyanto/minimvc nama-proyek
```

### Langkah Selanjutnya:
1. Masuk ke direktori proyek:
   ```bash
   cd nama-proyek
   ```
2. Salin atau sesuaikan konfigurasi database pada file `.env`:
   ```env
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=minimvc_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi database:
   ```bash
   php mini make:migration CreateUsersTable
   php mini migrate
   ```
4. Jalankan server pengembangan (arahkan *document root* ke folder `public/`):
   ```bash
   php -S localhost:8000 -t public
   ```
   Akses aplikasi melalui browser di `http://localhost:8000`.

---

## CLI Commands (`php mini`)

```bash
# Membuat File Generator
php mini make:controller ProductController
php mini make:model Product
php mini make:view products/index
php mini make:middleware RoleMiddleware
php mini make:migration CreateUsersTable

# Menjalankan Migrasi
php mini migrate
php mini migrate:fresh
```

---

## Panduan Penggunaan & CRUD

### 1. Request Validation
```php
use MiniMvc\Core\Request;

public function store(Request $request) {
    $data = $request->validate([
        'name' => 'required|min:3',
        'email' => 'required|email'
    ]);
}
```

### 2. Model Binding pada Routing (`routes/web.php`)
```php
use MiniMvc\Core\Router;
use App\Controllers\UserController;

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

    public function destroy($id) {
        User::destroy($id);
        $this->redirect('/users');
    }
}
```
