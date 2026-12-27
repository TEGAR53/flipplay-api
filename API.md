# Dokumentasi Endpoint API — FlipPlay

Base URL lokal: `http://127.0.0.1:8000/api`  
Header standar untuk semua request API:
- `Accept: application/json`
- `Authorization: Bearer <access_token>` (wajib untuk endpoint yang membutuhkan Auth)
- `Content-Type: application/json` (untuk body JSON; **jangan di-set manual** saat mengirim `FormData` upload file)

---

## Daftar Lengkap Endpoint

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| `POST` | `/api/auth/register` | Tidak | Public | Mendaftarkan pengguna baru. Input `role` diabaikan; selalu disimpan sebagai `user`. Mengembalikan `user` dan `access_token` (`201 Created`). |
| `POST` | `/api/auth/login` | Tidak | Public | Autentikasi dengan `email` dan `password`. Mengembalikan `access_token`, `token_type`, `expires_in`, dan `user` (`200 OK` atau `401`). |
| `POST` | `/api/auth/logout` | Ya (Bearer) | `user`, `creator` | Menonaktifkan / mem-blacklist token JWT aktif pada server (`200 OK`). |
| `GET` | `/api/auth/me` | Ya (Bearer) | `user`, `creator` | Mengembalikan data profil pengguna dari token JWT yang sedang aktif (`200 OK`). |
| `GET` | `/api/media` | Tidak | Public | Menampilkan daftar katalog media dengan urutan terbaru dulu (`latest('id')`) dan pagination (10 item/halaman). Mendukung filter `?title=`, `?genre=`, `?type=`, `?page=`. |
| `GET` | `/api/media/{media}` | Tidak | Public | Menampilkan detail satu media lengkap dengan `thumbnail_url` dan daftar pengguna yang mengoleksinya (`collected_by`). |
| `GET` | `/api/users` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar pengguna beserta koleksi medianya. |
| `GET` | `/api/users/{user}` | Ya (Bearer) | `user`, `creator` | Menampilkan detail satu pengguna beserta koleksi medianya. |
| `GET` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menampilkan daftar koleksi media milik pengguna tertentu. |
| `POST` | `/api/users/{user}/collection` | Ya (Bearer) | `user`, `creator` | Menambahkan media ke koleksi pengguna (body JSON: `{ "media_id": 1 }`). |
| `DELETE` | `/api/users/{user}/collection/{media}` | Ya (Bearer) | `user`, `creator` | Menghapus media dari koleksi pengguna. |
| `GET` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menampilkan daftar konten di Creator Studio dengan pagination (10/halaman). Mendukung filter `?title=`, `?genre=`, `?type=`, dan `?mine=1`. |
| `POST` | `/api/creator-studio/media` | Ya (Bearer) | `creator` | Menambahkan konten media baru. Mendukung `multipart/form-data` (`FormData`) untuk upload field `thumbnail` (`jpg,jpeg,png,webp`, maks. `2048` KB). Mengembalikan `201 Created`. |
| `GET` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Menampilkan detail konten media di Creator Studio. |
| `PUT\|PATCH` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Memperbarui konten media dan opsional mengganti `thumbnail`. Saat mengirim file melalui `FormData`, gunakan method `POST` dengan field `_method=PATCH` (method spoofing Laravel). |
| `POST` | `/api/creator-studio/media/{media}/thumbnail` | Ya (Bearer) | `creator` | Mengunggah atau mengganti file `thumbnail` untuk konten tertentu. Mengembalikan `thumbnail_url` publik (`storage/thumbnails/...`). |
| `DELETE` | `/api/creator-studio/media/{media}` | Ya (Bearer) | `creator` | Menghapus konten media dari database sekaligus menghapus file thumbnail terkait dari disk `public`. |

---

## Ringkasan Format Response Penting

### 1. Auth (`POST /api/auth/login` & `POST /api/auth/register`)
Response **tidak** dibungkus dalam `{ "data": ... }`:
```json
{
  "message": "Login berhasil",
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "token_type": "bearer",
  "expires_in": 3600,
  "user": {
    "id": 1,
    "username": "creator_fp",
    "name": "FlipPlay Creator",
    "email": "creator@flipplay.id",
    "role": "creator",
    "plan": "Premium"
  }
}
```

### 2. List Media (`GET /api/media` & `GET /api/creator-studio/media`)
Response menggunakan `MediaResource::collection()` (dibungkus `data`, `links`, `meta`):
```json
{
  "data": [
    {
      "id": 10,
      "title": "Frieren: Beyond Journey's End",
      "type": "Anime",
      "genre": "Fantasy",
      "release_year": 2023,
      "rating": 9.3,
      "creator": "Madhouse",
      "status": "Completed",
      "thumbnail": "thumbnails/abc123.jpg",
      "thumbnail_url": "http://127.0.0.1:8000/storage/thumbnails/abc123.jpg",
      "created_by": 1
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "total": 10
  }
}
```

### 3. Error Responses
- **`401 Unauthorized`**: Token belum dikirim, tidak valid, telah di-logout (blacklist), atau kedaluwarsa.
- **`403 Forbidden`**: Pengguna sudah login tetapi role tidak diizinkan (misal role `user` mengakses `/api/creator-studio/*`).
- **`404 Not Found`**: Resource tidak ditemukan.
- **`422 Unprocessable Content`**: Validasi input gagal, menyertakan objek `errors` per field:
  ```json
  {
    "message": "Judul media wajib diisi. (and 2 more errors)",
    "errors": {
      "title": ["Judul media wajib diisi."],
      "type": ["Jenis media wajib diisi."],
      "genre": ["Genre media wajib diisi."]
    }
  }
  ```
