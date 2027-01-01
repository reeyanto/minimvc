# MiniMVC PHP Framework

<p align="center">
  <img src="logo.svg" alt="MiniMVC Logo" width="200"/>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-1.7.0-blue.svg" alt="Version 1.7.0"/>
  <img src="https://img.shields.io/badge/license-MIT-green.svg" alt="License MIT"/>
</p>

**MiniMVC** adalah framework PHP ringan berarsitektur Model-View-Controller (MVC) buatan pengembang Indonesia yang dirancang cepat, elegan, dan siap digunakan melalui perintah `composer create-project`.

## 📂 Struktur Folder Proyek
```text
minimvc/
├── app/
│   ├── controllers/     # Berisi file Controller
│   ├── model/           # Berisi file Model ORM
│   ├── migrations/      # Berisi file skema migrasi database
│   ├── requests/        # Berisi file HTTP Form Request & Validasi
│   ├── views/           # Berisi file tampilan View (HTML/PHP)
│   ├── middlewares/     # Berisi file Middleware (Auth, dll)
│   ├── cores/           # Kelas inti (Application, Router, DB, dll)
│   ├── config/          # Konfigurasi aplikasi & database.php
│   └── route.php        # Pengaturan routing aplikasi
├── public/              # Document root (index.php)
├── .env.example         # Template konfigurasi (copy menjadi .env)
├── .env                 # Konfigurasi lokal (tidak ikut di-commit)
├── mini                 # CLI generator & migration tool
└── composer.json
```

---

## 🚀 Panduan Instalasi (Create Project)

Anda dapat membuat proyek baru menggunakan **MiniMVC** langsung melalui Composer:

```bash
composer create-project reeyanto/minimvc nama-proyek
cd nama-proyek
```

### 1. Konfigurasi Environment (`.env`)
Salin template `.env.example` menjadi `.env`, lalu sesuaikan kredensial database MySQL/MariaDB Anda:
```bash
# Linux / macOS / Git Bash
cp .env.example .env

# Windows (PowerShell)
copy .env.example .env
```
```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=minimvc_db
DB_USERNAME=root
DB_PASSWORD=
```
> File `.env` berisi kredensial dan **tidak ikut di-commit** (sudah masuk `.gitignore`).

### 2. Membuat Database
Pastikan database yang ditunjuk `DB_DATABASE` sudah ada:
```sql
CREATE DATABASE IF NOT EXISTS minimvc_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Menjalankan Migrasi Database
Gunakan CLI `php mini` untuk membuat dan menjalankan migrasi tabel:
```bash
# Membuat file migrasi tabel users
php mini make:migration CreateUsersTable

# Menjalankan migrasi database
php mini migrate

# (Opsional) Reset dan migrasi ulang dari awal
php mini migrate:fresh
```

### 4. Menjalankan Server Pengembangan
Arahkan *document root* web server Anda ke folder `public/`, atau jalankan server bawaan PHP:
```bash
php -S localhost:8000 -t public
```
Akses aplikasi di browser melalui `http://localhost:8000`.

---

## 🛠️ CLI Generator Commands (`php mini`)

MiniMVC menyediakan perintah CLI instan untuk mempercepat pengembangan:
```bash
php mini make:controller ProductController
php mini make:controller ProductController --resource   # Kerangka CRUD lengkap, store/update sudah pakai Request
php mini make:model Product
php mini make:request ProductRequest
php mini make:view products/index
php mini make:middleware RoleMiddleware
php mini make:migration CreateProductsTable
```

---

## 📖 Panduan Penggunaan & Contoh Kode

### 1. Pengaturan Routing (`app/route.php`)
```php
use MiniMvc\Cores\Router;
use App\Controllers\HomeController;

Router::get('/', [HomeController::class, 'index']);
Router::post('/items', [ItemController::class, 'store']);
Router::put('/items/{id}', [ItemController::class, 'update']);
Router::patch('/items/{id}', [ItemController::class, 'updatePartial']);
Router::delete('/items/{id}', [ItemController::class, 'destroy']);
```

### 2. Request Validation (`app/requests/`)
Buat Form Request dengan CLI generator, lalu definisikan rules di method `rules()`:
```bash
php mini make:request StoreUserRequest
```
```php
namespace App\Requests;
use MiniMvc\Cores\Request;

class StoreUserRequest extends Request {
    public function rules(): array {
        return [
            'name'  => 'required|min:3',
            'email' => 'required|email'
        ];
    }
}
```
> **Sejak v1.7.0**, model mendukung pemanggilan QueryBuilder secara statis - `User::where(...)`, `Entry::whereIn(...)`, `Role::orderBy(...)` - tanpa `Model::query()` manual; hasilnya QueryBuilder yang bisa dirantai sampai `get()`/`first()`/`count()`.
> **Sejak v1.6.0**, `QueryBuilder` kini mendukung `orWhere`, `orWhereRaw`, `whereRaw`, `whereIn`, `count()`, `offset()`, dan `groupBy()` — query kompleks (pencarian multi-kolom, paginasi, agregasi) tidak perlu lagi menembus SQL mentah.
> **Sejak v1.5.0**, `validate()` mendukung rule baru: `nullable`, `numeric`, `in:a,b,c`, `unique:table,column` (opsional `,exceptId`), `exists:table,column` — dengan pesan error berbahasa Inggris. Juga tersedia `Request::merge()` untuk override input programatik sebelum validasi.
> **Sejak v1.4.0**, Router mendukung verbs REST penuh (`put`/`patch`/`delete`) dan `Controller::json()` mengirim respons JSON terformat rapi (pretty print + karakter non-ASCII & slash tanpa escape).
> **Sejak v1.1.0**, Form Request otomatis divalidasi saat di-inject ke controller — cukup type-hint class-nya pada argumen method (lihat contoh CRUD di bawah). Bila validasi gagal, controller tidak dieksekusi. **Sejak v1.3.0** respons kegagalan bersifat kontekstual:
> - Client JSON/AJAX (header `Accept: application/json` atau `X-Requested-With: XMLHttpRequest`) menerima **JSON 422** berisi `errors` — cocok untuk API/fetch.
> - Submit form HTML biasa di-**redirect balik** ke halaman form (header `Referer`) dengan `errors` dan `old` (input lama) tersimpan di session flash.
>
> Ambil data flash di controller:
```php
public function create(Request $request) {
    $this->view('users/create', [
        'errors' => $request->getFlash('errors', []), // sekali baca, otomatis terhapus
        'old'    => $request->getFlash('old', []),
    ]);
}
```
> Alternatif tanpa Form Request: type-hint `Request` inti lalu panggil `$request->validate([...])` secara manual — perilaku kegagalannya sama.

### 3. Operasi CRUD di Controller (`app/controllers/`)
```php
namespace App\Controllers;
use MiniMvc\Cores\Controller;
use App\Requests\StoreUserRequest;
use App\Models\User;

class UserController extends Controller {
    public function index() {
        $users = User::all();
        $this->view('users/index', ['users' => $users]);
    }

    public function show(User $user) {
        $this->view('users/show', ['user' => $user]);
    }

    public function store(StoreUserRequest $request) {
        // Validasi sudah dijalankan otomatis oleh Router;
        // bila gagal, controller tidak akan pernah dieksekusi.
        User::create([
            'name'  => $request->input('name'),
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

---

## 📝 Error Logging
Setiap terjadi error atau *exception* pada aplikasi maupun CLI, sistem secara otomatis mencatatnya ke dalam file **`mini.log`** di root direktori proyek.
