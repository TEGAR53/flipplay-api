<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaThumbnailRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreatorStudioController extends Controller
{
    public function index(Request $request)
    {
        $media = Media::query()
            ->filter($request->only(['title', 'genre', 'type']))
            ->when($request->boolean('mine'), fn($q) => $q->where('user_id', auth('api')->id()))
            ->latest('id')
            ->paginate(10);

        return MediaResource::collection($media);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth('api')->user();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->storeThumbnail($request->file('thumbnail'));
        }

        $data['user_id'] = $user->id;
        $data['creator'] = $data['creator'] ?? $user->name;
        $data['status'] = $data['status'] ?? 'Completed';

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional([
                'message' => 'Konten berhasil dibuat di Creator Studio',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('users'));
    }

    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $this->storeThumbnail($request->file('thumbnail'), $media->thumbnail);
        }

        $media->update($data);

        return (new MediaResource($media->fresh()))
            ->additional([
                'message' => 'Konten berhasil diperbarui di Creator Studio',
            ]);
    }

    public function uploadThumbnail(UploadMediaThumbnailRequest $request, Media $media): MediaResource
    {
        $path = $this->storeThumbnail($request->file('thumbnail'), $media->thumbnail);

        $media->update(['thumbnail' => $path]);

        return (new MediaResource($media->fresh()))
            ->additional([
                'message'       => 'Thumbnail konten berhasil diunggah',
                'thumbnail_url' => url('storage/' . ltrim($path, '/')),
            ]);
    }

    public function destroy(Media $media): JsonResponse
    {
        $this->deleteThumbnailIfExists($media->thumbnail);

        $media->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus dari sistem FlipPlay',
        ], 200);
    }

    private function storeThumbnail(UploadedFile $file, ?string $oldPath = null): string
    {
        $this->deleteThumbnailIfExists($oldPath);

        return $file->store('thumbnails', 'public');
    }

    private function deleteThumbnailIfExists(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
