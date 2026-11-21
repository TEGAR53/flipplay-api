<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'username'         => $this->username,
            'name'             => $this->name,
            'email'            => $this->email,
            'plan'             => $this->plan,
            'created_at'       => $this->created_at?->toISOString(),
            'total_collection' => $this->whenLoaded('media', fn() => $this->media->count()),
            // Eager loading relasi media: hanya dimuat jika relasi 'media' di-load (whenLoaded)
            'collection'       => MediaResource::collection($this->whenLoaded('media')),
        ];
    }
}
