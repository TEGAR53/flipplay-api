# FlipPlay — REST API Platform Streaming & Library Media (Laravel 12)
> **Demo Praktikum Modul 4 Pemrograman Web**  
> Melanjutkan arsitektur FlipPlay dari simulasi OOP CLI (Modul 3) menjadi **RESTful API** berbasis database relasional menggunakan **Laravel 12**, **Eloquent ORM Many-to-Many**, **Form Request Validation**, dan **API Resource**.

---

## 📋 Daftar Isi
1. [Fitur & Ketentuan Demo](#-fitur--ketentuan-demo)
2. [Arsitektur & Struktur Entitas Database](#-arsitektur--struktur-entitas-database)
3. [Daftar Endpoint API (Routing)](#-daftar-endpoint-api-routing)
4. [Instalasi & Menjalankan Proyek](#-instalasi--menjalankan-proyek)
5. [Pengujian Endpoint (Postman & Automated Tests)](#-pengujian-endpoint-postman--automated-tests)
6. [Rubrik Penilaian & Bukti Implementasi](#-rubrik-penilaian--bukti-implementasi)
7. [Materi Pemahaman & Tanya Jawab Demo](#-materi-pemahaman--tanya-jawab-demo)

---

## 🎯 Fitur & Ketentuan Demo

| No | Ketentuan Demo | Status | Keterangan Implementasi |
|:--:|---|:---:|---|
| 1 | **Repository & Project Laravel** | ✅ | Menggunakan struktur Laravel 12 dengan Git repository. |
| 2 | **Minimal 2 Entitas dengan Relasi Eloquent** | ✅ | Entitas `Media` dan `User` dengan relasi `belongsToMany` via pivot `media_user`. |
| 3 | **Migration & Pivot Table** | ✅ | Schema migration untuk `users`, `media`, dan foreign key pivot table `media_user` (`cascadeOnDelete`, `unique`). |
| 4 | **CRUD Standar Entitas Media** | ✅ | `index`, `show`, `store`, `update`, `destroy` dengan status code HTTP yang presisi (`200`, `201`, `404`). |
| 5 | **Form Request Validation (422 Error)** | ✅ | `StoreMediaRequest`, `UpdateMediaRequest`, `AddCollectionRequest` dengan validasi unique, required, numerik, dan pesan berbahasa Indonesia. |
| 6 | **API Resource & `whenLoaded`** | ✅ | `MediaResource` dan `UserResource` menjamin konsistensi format JSON dan menghindari N+1 problem. |
| 7 | **Terdaftar di `routes/api.php`** | ✅ | Seluruh endpoint terverifikasi via `php artisan route:list`. |
| 8 | **Custom Action Relasi Antartabel** | ✅ | Menambahkan media ke koleksi (`POST /api/users/{user}/collection`) dan menghapus media (`DELETE /api/users/{user}/collection/{media}`). |
| 9 | **Pengujian Happy & Failure Path** | ✅ | 16 Automated Feature Tests (100% Passed) + file import Postman Collection lengkap (`FlipPlay_API.postman_collection.json`). |

---

## 🗄️ Arsitektur & Struktur Entitas Database

### 1. Entitas `Media` (`media`)
Menyimpan katalog media digital yang ada di platform FlipPlay (Anime, Manga, Novel).
- `id`: Primary key (BigInt unsigned)
- `title`: Judul media (`string`, unik)
- `type`: Jenis media (`Anime`, `Manga`, `Novel`, dll.)
- `genre`: Genre media (`string`)
- `release_year`: Tahun rilis (`integer`)
- `rating`: Rating skor (`decimal(3,1)`, rentang 0.0 – 10.0)
- `creator`: Studio animasi / Komikus / Penulis (`string`, nullable)
- `status`: Status tayang/terbit (`Completed` / `Ongoing`)
- `timestamps`: `created_at` & `updated_at`

### 2. Entitas `User` (`users`)
Menyimpan data pengguna platform FlipPlay.
- `id`: Primary key
- `username`: Username akun (`string`, unik)
- `name`: Nama lengkap pengguna
- `email`: Email pengguna (`string`, unik)
- `plan`: Paket langganan (`Free`, `Premium`)
- `timestamps`: `created_at` & `updated_at`

### 3. Pivot Table `media_user`
Menghubungkan relasi **Many-to-Many** antara `User` dan `Media`:
- `id`: Primary key pivot
- `user_id`: Foreign key ke `users.id` (`cascadeOnDelete`)
- `media_id`: Foreign key ke `media.id` (`cascadeOnDelete`)
- `unique(['user_id', 'media_id'])`: Menjamin satu user tidak dapat mengoleksi media yang sama dua kali.
- `timestamps`: Mencatat waktu saat media ditambahkan ke koleksi.

---

## 📡 Daftar Endpoint API (Routing)

Seluruh route didaftarkan di `routes/api.php` dan diverifikasi melalui `php artisan route:list`:

```
+-----------+-------------------------------------+--------------------------------------------------------+
| Method    | URI                                 | Action (Controller & Method)                           |
+-----------+-------------------------------------+--------------------------------------------------------+
| GET       | /api/media                          | App\Http\Controllers\MediaController@index             |
| POST      | /api/media                          | App\Http\Controllers\MediaController@store             |
| GET       | /api/media/{media}                  | App\Http\Controllers\MediaController@show              |
| PUT|PATCH | /api/media/{media}                  | App\Http\Controllers\MediaController@update            |
| DELETE    | /api/media/{media}                  | App\Http\Controllers\MediaController@destroy           |
| GET       | /api/users                          | App\Http\Controllers\UserController@index              |
| POST      | /api/users                          | App\Http\Controllers\UserController@store              |
| GET       | /api/users/{user}                   | App\Http\Controllers\UserController@show               |
| GET       | /api/users/{user}/collection        | App\Http\Controllers\UserController@getCollection      |
| POST      | /api/users/{user}/collection        | App\Http\Controllers\UserController@addToCollection    |
| DELETE    | /api/users/{user}/collection/{media}| App\Http\Controllers\UserController@removeFromCollection |
+-----------+-------------------------------------+--------------------------------------------------------+
```

---

## 🚀 Instalasi & Menjalankan Proyek

### 1. Kebutuhan Sistem
- **PHP** >= 8.2 (dengan extension `pdo_sqlite` atau `pdo_mysql`)
- **Composer** >= 2.0

### 2. Langkah Menjalankan
Buka PowerShell/Terminal di direktori proyek:

```powershell
# 1. Pastikan dependensi composer siap (sudah include vendor)
composer dump-autoload

# 2. Salin environment dan generate app key jika belum
cp .env.example .env
php artisan key:generate

# 3. Jalankan migration dan seeder data awal FlipPlay
php artisan migrate:fresh --seed

# 4. Jalankan local development server
php artisan serve
```

Server akan aktif di `http://127.0.0.1:8000`.

---

## 🧪 Pengujian Endpoint (Postman & Automated Tests)

### A. Pengujian Otomatis (PHPUnit / Pest)
Proyek ini dilengkapi dengan **16 skenario pengujian otomatis** yang mencakup seluruh happy path & failure path. Jalankan:

```powershell
php artisan test
```

Hasil eksekusi:
```text
   PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\ExampleTest
  ✓ the application returns a successful response

   PASS  Tests\Feature\MediaApiTest
  ✓ can list all media
  ✓ can filter media by title
  ✓ can create media successfully
  ✓ cannot create media with missing title
  ✓ cannot create media with duplicate title
  ✓ can show media details with collected users
  ✓ can update media
  ✓ can delete media

   PASS  Tests\Feature\UserCollectionApiTest
  ✓ can list users with collections
  ✓ can add media to user collection
  ✓ cannot add duplicate media to same user collection
  ✓ can get user collection
  ✓ can remove media from user collection
  ✓ cannot remove media not in user collection

  Tests:    16 passed (59 assertions)
  Duration: 1.12s
```

### B. Pengujian Menggunakan Postman
File Postman Collection siap pakai telah disediakan di root proyek:
📁 `FlipPlay_API.postman_collection.json`

**Cara Import ke Postman:**
1. Buka aplikasi **Postman**.
2. Klik tombol **Import** (di kiri atas).
3. Pilih file `FlipPlay_API.postman_collection.json`.
4. Seluruh request telah dikelompokkan ke dalam folder `1. Media (CRUD Standar)` dan `2. Pengguna & Koleksi (Custom Action Many-to-Many)`.
5. Environment variable `base_url` sudah otomatis terset ke `http://127.0.0.1:8000/api`.

---

## 📊 Matriks Pengujian Skenario Postman (Happy vs Failure Path)

| No | Endpoint | Method | Skenario | Expected Status | Response Deskripsi |
|:--:|---|:---:|---|:---:|---|
| 1 | `/api/media` | `GET` | Happy Path: Tampilkan seluruh media | `200 OK` | Array data media dengan pagination & API Resource |
| 2 | `/api/media?title=Demon` | `GET` | Happy Path: Cari media berdasar judul | `200 OK` | Hanya menampilkan judul yang mengandung "Demon" |
| 3 | `/api/media` | `POST` | Happy Path: Tambah media baru | `201 Created` | Objek media baru tersimpan di database |
| 4 | `/api/media` | `POST` | **Failure Path: Judul kosong** | `422 Unprocessable` | `{"message": "...", "errors": {"title": ["Judul media wajib diisi."]}}` |
| 5 | `/api/media` | `POST` | **Failure Path: Judul duplikat** | `422 Unprocessable` | `{"message": "...", "errors": {"title": ["Judul media sudah terdaftar di sistem."]}}` |
| 6 | `/api/media/1` | `GET` | Happy Path: Detail media & kolektor | `200 OK` | Objek media memuat relasi `collected_by` (whenLoaded) |
| 7 | `/api/media/999` | `GET` | **Failure Path: ID tidak ditemukan** | `404 Not Found` | Model not found exception |
| 8 | `/api/media/1` | `PATCH` | Happy Path: Update parsial rating | `200 OK` | Rating media terupdate |
| 9 | `/api/media/9` | `DELETE` | Happy Path: Hapus media | `200 OK` | `{"message": "Media berhasil dihapus dari sistem FlipPlay"}` |
| 10 | `/api/users/1/collection` | `GET` | Happy Path: Lihat koleksi Aldi | `200 OK` | Daftar media yang ada dalam koleksi Aldi |
| 11 | `/api/users/2/collection` | `POST` | Happy Path: Tambah media ke koleksi | `201 Created` | Relasi tersambung via pivot, koleksi bertambah |
| 12 | `/api/users/1/collection` | `POST` | **Failure Path: Media sama 2x (duplikat)** | `422 Unprocessable` | `{"message": "Media sudah ada di dalam koleksi pengguna"}` |
| 13 | `/api/users/2/collection/5` | `DELETE` | Happy Path: Hapus media dr koleksi | `200 OK` | `{"message": "Media '...' berhasil dihapus dari koleksi pengguna"}` |
| 14 | `/api/users/2/collection/1` | `DELETE` | **Failure Path: Media tidak ada di koleksi** | `404 Not Found` | `{"message": "Media tidak ditemukan di dalam koleksi pengguna"}` |

---

## 💡 Materi Pemahaman & Tanya Jawab Demo (Nilai 10%)

### 1. Mengapa menggunakan `belongsToMany` dan tabel pivot?
> **Jawaban:** Relasi antara `User` dan `Media` adalah relasi **banyak-ke-banyak (Many-to-Many)**. Satu pengguna dapat memiliki banyak media dalam koleksinya, dan satu media yang sama dapat dikoleksi oleh banyak pengguna yang berbeda. Untuk merepresentasikan struktur ini secara normalisasi basis data, diperlukan tabel perantara (**pivot table**) yaitu `media_user` yang menyimpan pasangan foreign key `user_id` dan `media_id`.

### 2. Mengapa validasi dipisah ke `FormRequest` bukan langsung di Controller?
> **Jawaban:** Mengikuti prinsip **Single Responsibility Principle (SRP)**. Controller hanya bertugas sebagai pengatur alur (traffic controller) antara HTTP request dan business logic. Dengan memindahkan aturan validasi ke class Form Request terpisah (`StoreMediaRequest`, `AddCollectionRequest`), kode controller menjadi jauh lebih bersih, mudah dibaca, dan aturan validasi dapat digunakan ulang (*reusable*). Laravel otomatis menghentikan request dan mengembalikan respons error **422 Unprocessable Content** beserta pesan spesifik jika validasi gagal.

### 3. Apa fungsi API Resource dan method `whenLoaded()`?
> **Jawaban:**
> - **API Resource** bertindak sebagai *transformation layer* antara Model Eloquent dan respons JSON client. Resource menyembunyikan kolom sensitif (seperti password, hash internal), memformat struktur field secara konsisten, dan memisahkan representasi data dari skema tabel database.
> - **`whenLoaded()`** digunakan untuk memuat data relasi **hanya jika relasi tersebut telah di-eager load** oleh controller (misalnya melalui `$media->load('users')`). Hal ini mencegah masalah **N+1 Query Problem** dan mencegah overhead query database yang tidak perlu pada endpoint yang tidak membutuhkan relasi terkait (misalnya pada endpoint `index`).

### 4. Perbedaan status code `200`, `201`, `404`, dan `422` pada REST API:
> - **`200 OK`**: Request berhasil diproses (misal: GET daftar media, GET detail, UPDATE, atau DELETE).
> - **`201 Created`**: Request berhasil dan mengakibatkan entitas baru berhasil dibuat (misal: POST media baru atau attach media ke koleksi).
> - **`404 Not Found`**: Resource yang dicari (berdasarkan ID pada URL) tidak ditemukan di database.
> - **`422 Unprocessable Content`**: Request ditolak karena data yang dikirim client tidak lolos validasi (misal: field kosong, data duplikat, atau format salah).
