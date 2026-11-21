# FlipPlay — Prototype Backend Engine (OOP PHP)

Proyek ini adalah implementasi simulasi backend engine berbasis **Object-Oriented Programming (OOP) PHP 8+** untuk platform streaming & membaca konten media **FlipPlay**, dibuat sebagai pemenuhan tugas **Demo Praktikum Modul 3 Pemrograman Web**.

---

## 📁 Struktur Direktori

```
flipplay/
├── index.php                         # Entry point utama simulasi CLI
├── autoload.php                      # PSR-4 Autoloader
├── README.md                         # Dokumentasi proyek
└── src/
    ├── Models/
    │   ├── Media.php                 # Abstract Base Class
    │   ├── Anime.php                 # Subclass turunan dari Media
    │   ├── Manga.php                 # Subclass turunan dari Media
    │   ├── Novel.php                 # Subclass turunan dari Media
    │   └── User.php                  # Model Pengguna & Koleksinya
    ├── Repositories/
    │   └── MediaRepository.php       # In-memory storage & query repository
    └── Services/
        ├── LibraryService.php        # Business logic manajemen media & koleksi
        └── DisplayService.php        # Presenter output CLI berformat rapi
```

---

## 🎯 Pemenuhan 8 Ketentuan Demo

| No | Ketentuan Demo | Bukti Implementasi |
|:--:|---|---|
| 1 | **Minimal 3 class** | Memiliki **7 class**: `Media`, `Anime`, `Manga`, `Novel`, `User`, `MediaRepository`, `LibraryService`, `DisplayService`. |
| 2 | **Menerapkan constructor (`__construct`)** | Setiap class memiliki `__construct()` dengan inisialisasi properti lengkap. |
| 3 | **Memiliki property dan method** | Properti typed (mis. `int $id`, `string $title`) serta method getter, setter, dan query di setiap class. |
| 4 | **Access modifier tepat** | Menggunakan `private` untuk enkapsulasi internal, `protected` untuk inheritance pada base class, dan `public` untuk interface publik. |
| 5 | **Inheritance sederhana / struktur rapi** | `Media` adalah `abstract class`. `Anime`, `Manga`, dan `Novel` mewarisi `Media` menggunakan `extends` dan mengimplementasikan method abstract `getMediaType()` & `getDetail()`. |
| 6 | **Type hinting & return type** | Seluruh parameter dan return type dideklarasikan eksplisit (contoh: `public function findById(int $id): ?Media`). |
| 7 | **Namespace untuk organisasi** | Menggunakan 3 namespace modular: `FlipPlay\Models`, `FlipPlay\Repositories`, `FlipPlay\Services`. |
| 8 | **Satu file utama (`index.php`)** | [index.php](file:///d:/Semester%205/Pemrograman%20Web/Modul%203/Demo/flipplay/index.php) bertindak sebagai entry point tunggal. |

---

## 🚀 Alur Simulasi (Sesuai Soal)

1. **Menambahkan media ke dalam library**
   - Menambahkan 9 media (3 Anime, 3 Manga, 3 Novel) dengan data lengkap (judul, genre, tahun rilis, rating, episode/chapter/volume, studio/author/publisher).
2. **Menampilkan daftar media yang tersedia**
   - Menampilkan ringkasan seluruh media dalam format tabel CLI satu baris per media.
3. **Mencari media berdasarkan judul dan genre**
   - Pencarian judul case-insensitive: `"demon"`, `"berserk"`, `"re:zero"`.
   - Pencarian kategori genre: `"Action"`.
4. **Menampilkan informasi detail suatu media**
   - Mengambil detail mendalam per item (Steins;Gate, Berserk, Re:Zero) menampilkan atribut khusus tipe media masing-masing.
5. **Menampilkan dan mengelola koleksi media milik pengguna**
   - Membuat dua pengguna: `aldi_fp` (Premium) dan `sari_fp` (Free).
   - Menambahkan item ke koleksi pengguna.
   - Penanganan pencegahan duplikasi item di koleksi.
   - Penanganan validasi item yang tidak ditemukan di library.
   - Menghapus media dari koleksi pengguna.

---

## 💻 Cara Menjalankan Simulasi

Pastikan PHP 8.0 atau lebih baru sudah terpasang di sistem. Buka terminal pada folder proyek dan jalankan:

```powershell
php "d:\Semester 5\Pemrograman Web\Modul 3\Demo\flipplay\index.php"
```

atau arahkan ke direktori `flipplay/`:

```powershell
cd "d:\Semester 5\Pemrograman Web\Modul 3\Demo\flipplay"
php index.php
```

---

## 🧠 Konsep OOP yang Diterapkan

- **Abstraction**: `Media` didefinisikan sebagai class abstract yang tidak dapat diinstansiasi langsung, memaksa subclass mendefinisikan implementasi `getMediaType()` dan `getDetail()`.
- **Encapsulation**: Semua properti dilindungi dengan visibility `private` atau `protected` dan hanya dapat diakses melalui getter/method publik.
- **Inheritance & Polymorphism**: `Anime`, `Manga`, dan `Novel` berbagi basis properti yang sama melalui `Media`, namun memiliki implementasi detail yang berbeda-beda saat dipanggil secara polimorfis oleh `LibraryService`.
- **Single Responsibility Principle (SRP)**:
  - `MediaRepository`: Khusus menangani penyimpanan data.
  - `LibraryService`: Khusus menangani aturan bisnis dan transaksi koleksi.
  - `DisplayService`: Khusus menangani formatting output terminal.

