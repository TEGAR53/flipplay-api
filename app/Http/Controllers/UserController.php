<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddCollectionRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna beserta relasi koleksinya.
     */
    public function index()
    {
        $users = User::with('media')->paginate(10);
        return UserResource::collection($users);
    }

    /**
     * Menambahkan pengguna baru ke sistem (Status code: 201 Created).
     */
    public function store(StoreUserRequest $request)
    {
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Menampilkan profil pengguna beserta detail koleksi medianya.
     */
    public function show(User $user)
    {
        return new UserResource($user->load('media'));
    }

    /**
     * Menampilkan koleksi media yang dimiliki seorang pengguna.
     */
    public function getCollection(User $user)
    {
        return MediaResource::collection($user->media()->latest('media_user.created_at')->get());
    }

    /**
     * Custom Action: Menambahkan media ke koleksi pribadi pengguna.
     * Mencegah duplikasi data (menghasilkan status code 422 jika sudah pernah ditambahkan).
     */
    public function addToCollection(AddCollectionRequest $request, User $user)
    {
        $mediaId = $request->validated()['media_id'];

        // Cek duplikasi media di koleksi pengguna
        if ($user->media()->where('media_id', $mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di dalam koleksi pengguna',
                'errors'  => [
                    'media_id' => ['Media ini sudah pernah ditambahkan ke koleksi Anda sebelumnya.'],
                ],
            ], 422);
        }

        $user->media()->attach($mediaId);

        $media = Media::find($mediaId);

        return response()->json([
            'message' => "Media '{$media->title}' berhasil ditambahkan ke koleksi pengguna",
            'user'    => new UserResource($user->load('media')),
        ], 201);
    }

    /**
     * Custom Action: Menghapus media dari koleksi pribadi pengguna.
     * Mengembalikan status 404 jika media tidak ditemukan di koleksi pengguna.
     */
    public function removeFromCollection(User $user, Media $media)
    {
        if (!$user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna',
            ], 404);
        }

        $user->media()->detach($media->id);

        return response()->json([
            'message' => "Media '{$media->title}' berhasil dihapus dari koleksi pengguna",
        ], 200);
    }
}
