<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    /**
     * Menampilkan daftar seluruh media yang tersedia di FlipPlay.
     * Mendukung query filter pencarian:
     * - ?title=...  (mencari media berdasarkan judul)
     * - ?genre=...  (filter berdasarkan genre)
     * - ?type=...   (filter berdasarkan tipe: Anime, Manga, Novel)
     */
    public function index(Request $request)
    {
        $query = Media::query();

        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->query('title') . '%');
        }

        if ($request->filled('genre')) {
            $query->where('genre', 'like', '%' . $request->query('genre') . '%');
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $media = $query->paginate(10);

        return MediaResource::collection($media);
    }

    /**
     * Menambahkan media baru ke dalam sistem (Status code: 201 Created).
     */
    public function store(StoreMediaRequest $request)
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan detail satu media beserta pengguna yang memasukkannya ke koleksi.
     * Menggunakan Route Model Binding & Eager Loading relasi users.
     */
    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }

    /**
     * Memperbarui data media yang ada di sistem (Status code: 200 OK).
     */
    public function update(UpdateMediaRequest $request, Media $media)
    {
        $media->update($request->validated());

        return new MediaResource($media);
    }

    /**
     * Menghapus media dari sistem (Status code: 200 OK).
     */
    public function destroy(Media $media)
    {
        $media->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus dari sistem FlipPlay',
        ], 200);
    }
}
