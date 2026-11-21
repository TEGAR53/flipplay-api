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
    public function index()
    {
        $users = User::with('media')->paginate(10);
        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $user)
    {
        return new UserResource($user->load('media'));
    }

    public function getCollection(User $user)
    {
        return MediaResource::collection($user->media()->latest('media_user.created_at')->get());
    }

    public function addToCollection(AddCollectionRequest $request, User $user)
    {
        $mediaId = $request->validated()['media_id'];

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
