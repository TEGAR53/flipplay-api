<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'title'         => $this->title,
            'type'          => $this->type,
            'genre'         => $this->genre,
            'release_year'  => $this->release_year,
            'rating'        => (float) $this->rating,
            'creator'       => $this->creator,
            'status'        => $this->status,
            'thumbnail'     => $this->thumbnail,
            'thumbnail_url' => $this->thumbnail ? url('storage/' . ltrim($this->thumbnail, '/')) : null,
            'created_by'    => $this->user_id,
            'created_at'    => $this->created_at?->toISOString(),
            'updated_at'    => $this->updated_at?->toISOString(),
            'collected_by'  => $this->whenLoaded('users', function () {
                return $this->users->map(fn($user) => [
                    'id'       => $user->id,
                    'username' => $user->username,
                    'name'     => $user->name,
                    'email'    => $user->email,
                    'role'     => $user->role ?? 'user',
                    'plan'     => $user->plan,
                    'added_at' => $user->pivot?->created_at?->toISOString(),
                ]);
            }),
        ];
    }
}
