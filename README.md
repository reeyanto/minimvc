# MiniMVC PHP Framework

<p align="center">
  <img src="minimvc.jpg" alt="MiniMVC Logo" width="200"/>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-0.3.0-blue.svg" alt="Version 0.3.0"/>
  <img src="https://img.shields.io/badge/license-MIT-green.svg" alt="License MIT"/>
</p>

**MiniMVC** adalah framework PHP ringan berarsitektur Model-View-Controller (MVC) buatan pengembang Indonesia yang dirancang cepat, elegan, dan siap digunakan melalui perintah `composer create-project`.

## Struktur Folder Proyek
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
│   └── route.php        # Pengaturan routing aplikasi
├── public/              # Document root (index.php)
├── .env                 # Konfigurasi database & lingkungan
├── mini                 # CLI generator & migration tool
└── composer.json
```

---

## Panduan Instalasi (Create Project)

```bash
composer create-project reeyanto/minimvc nama-proyek
cd nama-proyek
```

### Konfigurasi `.env`:
```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=minimvc_db
DB_USERNAME=root
DB_PASSWORD=
```

### Menjalankan Migrasi & Server:
```bash
# Migrasi database
php mini make:migration CreateUsersTable
php mini migrate

# Menjalankan server lokal (arahakn ke public/)
php -S localhost:8000 -t public
```

---

## CLI Commands (`php mini`)

```bash
php mini make:controller ProductController
php mini make:model Product
php mini make:request ProductRequest
php mini make:view products/index
php mini make:middleware RoleMiddleware
php mini make:migration CreateProductsTable
php mini migrate
php mini migrate:fresh
```
