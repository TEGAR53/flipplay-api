# FlipPlay

**FlipPlay** adalah aplikasi web katalog dan manajemen koleksi media digital (Anime, Manga, dan Novel) yang mengusung arsitektur terpisah antara **Frontend** (HTML5, CSS3, Vanilla JavaScript) dan **Backend REST API** (Laravel 12). Sistem ini dilengkapi autentikasi berbasis JSON Web Token (JWT), pembatasan akses berdasarkan role (`user` dan `creator`), manajemen konten melalui **Creator Studio**, serta unggah gambar cover thumbnail ke storage publik Laravel.

---

## Fitur Utama

- **Autentikasi JWT:** Registrasi akun baru, login, pengecekan profil sesi (`/api/auth/me`), serta logout dengan mekanisme invalidasi token (JWT blacklist).
- **Otorisasi Berbasis Role (RBAC):** Pemisahan hak akses antara `guest`, `user`, dan `creator` pada level middleware API (`auth:api`, `role:creator`) maupun tampilan menu serta *route guard* di sisi frontend.
- **Creator Studio (CRUD Media):** Pembuatan, pembaruan, dan penghapusan konten Anime, Manga, maupun Novel oleh akun `creator` melalui endpoint terproteksi `/api/creator-studio/media`.
- **Upload Poster Thumbnail:** Unggah gambar cover berformat `JPG`, `JPEG`, `PNG`, atau `WEBP` (maksimal 2 MB) ke disk `public` Laravel menggunakan `FormData`, lengkap dengan URL publik (`thumbnail_url`) dan *method spoofing* `_method=PATCH` saat pembaruan data.
- **Pencarian, Filter, & Koleksi Pribadi:** Pencarian berdasarkan judul (`?title=`), filter tipe media dan genre (`?type=`, `?genre=`), pagination katalog, modal detail media, serta pengelolaan daftar koleksi pribadi pengguna.
- **Validasi Request & Penanganan Error:** Validasi input backend melalui `FormRequest` yang ditampilkan per field di frontend (`422`), penanganan status `401` (pengalihan otomatis saat sesi kedaluwarsa) dan `403`, pencegahan *double-submit*, serta sanitasi output HTML dasar (`escapeHtml`) untuk mencegah XSS.
- **Antarmuka Tema Gelap Responsif:** Tata letak modern bertema gelap yang menyesuaikan layar desktop, tablet, dan mobile dengan indikator loading serta notifikasi status (*flash banner*).

---

## Tech Stack

| Layer | Teknologi |
|---|---|
| **Frontend** | HTML5, CSS3, Vanilla JavaScript (ES6+, Fetch API, `FormData`) |
| **Backend** | Laravel 12, PHP 8.2+ |
| **Database** | MySQL |
| **Authentication** | JSON Web Token (`php-open-source-saver/jwt-auth`) |
| **File Storage** | Laravel Filesystem (`public` disk & symbolic link `public/storage`) |
| **Testing & Dokumentasi** | PHPUnit (`php artisan test`), Postman Collection, `API.md` |

---

## Hak Akses Pengguna (User Roles)

| Fitur / Akses | Guest | User | Creator |
|---|---|---|---|
| Melihat katalog dan detail media publik | Ya | Ya | Ya |
| Mencari dan memfilter daftar media | Ya | Ya | Ya |
| Registrasi dan login akun | Ya | Ya | Ya |
| Mengambil profil sesi (`/api/auth/me`) & logout | Tidak | Ya | Ya |
| Melihat daftar pengguna & mengelola koleksi pribadi | Tidak | Ya | Ya |
| Mengakses halaman & menu **Creator Studio** | Tidak | Tidak (`403`) | Ya |
| Menambah, mengubah, dan menghapus konten media | Tidak | Tidak (`403`) | Ya |
| Mengunggah dan mengganti file thumbnail media | Tidak | Tidak (`403`) | Ya |

> Setiap akun yang mendaftar melalui halaman **Register** (`POST /api/auth/register`) secara otomatis diberikan role `user`.

---

## Struktur Project

```text
Demo/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # AuthController, MediaController, CreatorStudioController, UserController
│   │   ├── Middleware/           # RoleMiddleware (role:creator)
│   │   ├── Requests/             # LoginRequest, RegisterRequest, StoreMediaRequest, UpdateMediaRequest, UploadMediaThumbnailRequest, dll.
│   │   └── Resources/            # MediaResource (termasuk thumbnail_url), UserResource
│   └── Models/                   # User, Media
├── config/
│   ├── auth.php                  # Konfigurasi guard api dengan driver jwt
│   ├── cors.php                  # Pengaturan CORS (allowed_origins via CORS_ALLOWED_ORIGINS)
│   ├── database.php              # Konfigurasi koneksi database
│   ├── filesystems.php           # Konfigurasi disk public untuk penyimpanan thumbnail
│   └── jwt.php                   # Pengaturan TTL & konfigurasi JWT
├── database/
│   ├── migrations/               # Skema tabel users, media, media_user, role, & thumbnail
│   └── seeders/                  # DatabaseSeeder (akun creator, user, & 9 data media awal)
├── frontend/
│   ├── .env.example              # Referensi environment VITE_API_BASE_URL
│   ├── index.html                # Halaman utama katalog media & koleksi pribadi
│   ├── login.html                # Halaman masuk akun + tombol quick-fill akun demo
│   ├── register.html             # Halaman pendaftaran akun baru
│   ├── creator-studio.html       # Dashboard Creator Studio (route guard role creator, CRUD + FormData)
│   ├── css/
│   │   └── style.css             # Styling antarmuka responsif tema gelap FlipPlay
│   └── js/
│       ├── config.js             # Konstanta terpusat API_BASE_URL
│       ├── api.js                # Helper apiFetch(), handleExpiredSession(), escapeHtml(), & parser error
│       ├── auth.js               # Logika login, register, logout, renderNavigation(), & requireCreatorGuard()
│       ├── home.js               # Render katalog, filter, pagination, modal detail, & koleksi user
│       └── creator-studio.js     # CRUD Creator Studio, upload FormData, & method spoofing _method=PATCH
├── routes/
│   └── api.php                   # Definisi endpoint public, protected (auth:api), & creator-studio
├── tests/                        # Pengujian otomatis PHPUnit
├── .env.example                  # Template konfigurasi environment backend
├── API.md                        # Dokumentasi lengkap seluruh endpoint REST API
├── FlipPlay_API.postman_collection.json  # Koleksi pengujian REST API Postman
└── README.md
```

---

## Instalasi & Konfigurasi

### Prasyarat
- **PHP >= 8.2** dan **Composer**
- **MySQL Server** (misalnya melalui Laragon / XAMPP)
- **Local Static Server** untuk frontend (VS Code Live Server, Node.js, atau Python)

### 1. Instalasi Dependensi & Konfigurasi Backend
Masuk ke direktori utama project dan install dependensi PHP (jika folder `vendor/` belum tersedia):

```powershell
composer install
```

Salin file template `.env.example` menjadi `.env` (jika belum ada):

```powershell
cp .env.example .env
```

Pastikan konfigurasi pada `.env` sesuai dengan lingkungan lokalmu:

```env
APP_NAME=FlipPlay
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay
DB_USERNAME=root
DB_PASSWORD=
```

Generate *application key* dan *JWT secret*:

```powershell
php artisan key:generate
php artisan jwt:secret
```

### 2. Migrasi Database, Seeder, & Storage Link
Pastikan layanan MySQL aktif dan database `flipplay` sudah dibuat, lalu jalankan migrasi beserta seeder data awal dan buat *symbolic link* agar file thumbnail dapat diakses melalui browser:

```powershell
php artisan migrate:fresh --seed
php artisan storage:link
php artisan config:clear
```

> **Catatan PHP Laragon:** Jika PHP bawaan di terminal masih versi 8.1, jalankan perintah `php` / `artisan` menggunakan binary PHP 8.2+ dari Laragon:
> ```powershell
> D:\laragon\bin\php\php-8.2.35-Win32-vs16-x64\php.exe artisan migrate:fresh --seed
> ```

### 3. Akun Demo (`DatabaseSeeder`)
Seeder menyediakan tiga akun siap pakai untuk pengujian hak akses `creator` dan `user` (seluruhnya menggunakan password `password123`):

| Role | Username | Email | Password | Akses |
|---|---|---|---|---|
| `creator` | `creator_fp` | `creator@flipplay.id` | `password123` | Semua fitur user + **Creator Studio** |
| `user` | `aldi_fp` | `aldi@flipplay.id` | `password123` | Katalog publik + koleksi pribadi |
| `user` | `sari_fp` | `sari@flipplay.id` | `password123` | Katalog publik + koleksi pribadi |

---

## Menjalankan Aplikasi

### 1. Menjalankan Server Backend (Laravel API)
Dari direktori root project, jalankan server lokal Laravel:

```powershell
php artisan serve
```
*(Atau gunakan path PHP 8.2+ Laragon jika default terminal masih PHP 8.1).*

API backend akan aktif di `http://127.0.0.1:8000` dengan base URL API `http://127.0.0.1:8000/api` (sesuai pengaturan `API_BASE_URL` di `frontend/js/config.js`).

### 2. Menjalankan Frontend
Folder `frontend/` menggunakan HTML, CSS, dan JavaScript murni tanpa perlu proses *build*. Pilih salah satu cara berikut:

- **VS Code Live Server (Direkomendasikan):**  
  Buka `frontend/index.html`, klik kanan, lalu pilih **Open with Live Server** (umumnya berjalan di `http://127.0.0.1:5500/frontend/index.html`).
- **Node.js (`npx serve`):**
  ```powershell
  npx serve frontend -l 5500
  ```
  Kemudian buka `http://127.0.0.1:5500` di browser.
- **Python HTTP Server:**
  ```powershell
  cd frontend
  python -m http.server 5500
  ```
  Kemudian buka `http://127.0.0.1:5500/index.html`.

> **Konfigurasi CORS:** Pengaturan origin yang diizinkan berada di `config/cors.php` (menggunakan `CORS_ALLOWED_ORIGINS` pada `.env`). Secara default sudah mengizinkan origin lokal umum seperti port `5500`, `5173`, `3000`, dan `8000`.

---

## Daftar Endpoint API

Semua endpoint memakai prefix `/api` (didefinisikan di `routes/api.php`). Endpoint terproteksi mewajibkan header `Authorization: Bearer <token>`. Detail parameter dan contoh respons tersedia lengkap di [`API.md`](API.md).

| Method | Endpoint | Hak Akses | Fungsi |
|---|---|---|---|
| `POST` | `/api/auth/register` | Public | Mendaftarkan akun baru (otomatis role `user`) |
| `POST` | `/api/auth/login` | Public | Login pengguna dan mengembalikan JWT `access_token` |
| `GET` | `/api/auth/me` | Authenticated (`user`, `creator`) | Mengambil profil pengguna yang sedang login |
| `POST` | `/api/auth/logout` | Authenticated (`user`, `creator`) | Mengakhiri sesi dan mem-blacklist token JWT |
| `GET` | `/api/media` | Public | Daftar katalog media (pagination, `?title=`, `?genre=`, `?type=`) |
| `GET` | `/api/media/{media}` | Public | Detail satu media beserta `thumbnail_url` dan daftar kolektor |
| `GET` | `/api/users` | Authenticated (`user`, `creator`) | Daftar seluruh pengguna beserta koleksinya |
| `GET` | `/api/users/{user}` | Authenticated (`user`, `creator`) | Detail pengguna tertentu dan koleksinya |
| `GET` | `/api/users/{user}/collection` | Authenticated (`user`, `creator`) | Mengambil daftar koleksi media milik pengguna |
| `POST` | `/api/users/{user}/collection` | Authenticated (`user`, `creator`) | Menambahkan media ke koleksi pengguna |
| `DELETE` | `/api/users/{user}/collection/{media}` | Authenticated (`user`, `creator`) | Menghapus media dari koleksi pengguna |
| `GET` | `/api/creator-studio/media` | Creator (`auth:api`, `role:creator`) | Daftar media di Creator Studio (mendukung `?mine=1`) |
| `POST` | `/api/creator-studio/media` | Creator (`auth:api`, `role:creator`) | Menambah media baru (mendukung upload `thumbnail` via `FormData`) |
| `GET` | `/api/creator-studio/media/{media}` | Creator (`auth:api`, `role:creator`) | Detail media di Creator Studio |
| `PUT \| PATCH` | `/api/creator-studio/media/{media}` | Creator (`auth:api`, `role:creator`) | Memperbarui data dan/atau mengganti thumbnail media |
| `POST` | `/api/creator-studio/media/{media}/thumbnail` | Creator (`auth:api`, `role:creator`) | Mengunggah atau mengganti file thumbnail secara terpisah |
| `DELETE` | `/api/creator-studio/media/{media}` | Creator (`auth:api`, `role:creator`) | Menghapus media beserta file thumbnail-nya |

> **Catatan Update dengan `FormData`:** Saat memperbarui media disertai file gambar, frontend mengirimkan request `POST /api/creator-studio/media/{media}` dengan field tambahan `_method=PATCH` (*method spoofing*).

---

## Pengujian & Postman Collection

### Automated Testing (PHPUnit)
Jalankan seluruh *automated test* Laravel dengan perintah:

```powershell
php artisan test
```

### Postman Collection
Skenario pengujian REST API tersedia pada file [`FlipPlay_API.postman_collection.json`](FlipPlay_API.postman_collection.json) yang terbagi ke dalam 4 folder utama:
1. `1. Autentikasi JWT (/api/auth)`
2. `2. Public Catalog Media (/api/media)`
3. `3. Pengguna & Koleksi (Protected: auth:api)`
4. `4. Creator Studio & File Upload (auth:api + role:creator)`

#### Cara Import & Penggunaan
1. Pastikan MySQL dan server Laravel (`php artisan serve`) sudah berjalan.
2. Buka Postman → klik **Import** → pilih file `FlipPlay_API.postman_collection.json`.
3. Periksa tab **Variables** pada collection:
   - `base_url`: default `http://127.0.0.1:8000/api`
   - `user_token` & `creator_token`: terisi otomatis oleh *test script* setelah menjalankan request login `user` atau `creator`
   - `created_media_id`: otomatis menyimpan ID media yang dibuat pada pengujian Creator Studio
4. Untuk menguji upload gambar pada endpoint tambah/ubah media atau `/thumbnail`, pilih file gambar lokal (`JPG`/`JPEG`/`PNG`/`WEBP`, maks. 2 MB) pada field `thumbnail` bertipe **File** di tab **Body -> form-data**.
