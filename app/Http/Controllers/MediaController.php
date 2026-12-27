<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $media = Media::query()
            ->filter($request->only(['title', 'genre', 'type']))
            ->latest('id')
            ->paginate(10);

        return MediaResource::collection($media);
    }

    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }
}
