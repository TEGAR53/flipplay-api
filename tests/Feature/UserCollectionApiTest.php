<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class UserCollectionApiTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    public function test_can_list_users_with_collections(): void
    {
        $user = User::create([
            'username' => 'test_user',
            'name'     => 'Test User',
            'email'    => 'test@example.com',
            'plan'     => 'Free',
            'password' => 'password123',
        ]);

        $response = $this->withToken($this->tokenFor($user))->getJson('/api/users');

        $response->assertStatus(200)
                 ->assertJsonPath('data.0.username', 'test_user');
    }

    public function test_can_add_media_to_user_collection(): void
    {
        $user = User::create([
            'username' => 'aldi_fp',
            'name'     => 'Aldi Pratama',
            'email'    => 'aldi@flipplay.id',
            'plan'     => 'Premium',
            'password' => 'password123',
        ]);

        $media = Media::create([
            'title'        => 'Berserk',
            'type'         => 'Manga',
            'genre'        => 'Dark Fantasy',
            'release_year' => 1989,
            'rating'       => 9.4,
        ]);

        $response = $this->withToken($this->tokenFor($user))->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $media->id,
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('message', "Media 'Berserk' berhasil ditambahkan ke koleksi pengguna")
                 ->assertJsonPath('user.total_collection', 1);

        $this->assertDatabaseHas('media_user', [
            'user_id'  => $user->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_cannot_add_duplicate_media_to_same_user_collection(): void
    {
        $user = User::create([
            'username' => 'aldi_fp',
            'name'     => 'Aldi Pratama',
            'email'    => 'aldi@flipplay.id',
            'plan'     => 'Premium',
            'password' => 'password123',
        ]);

        $media = Media::create([
            'title'        => 'Berserk',
            'type'         => 'Manga',
            'genre'        => 'Dark Fantasy',
            'release_year' => 1989,
            'rating'       => 9.4,
        ]);

        // Attach first time
        $user->media()->attach($media->id);

        // Attempt second time (duplicate)
        $response = $this->withToken($this->tokenFor($user))->postJson("/api/users/{$user->id}/collection", [
            'media_id' => $media->id,
        ]);

        $response->assertStatus(422)
                 ->assertJsonPath('message', 'Media sudah ada di dalam koleksi pengguna')
                 ->assertJsonValidationErrors(['media_id']);
    }

    public function test_can_get_user_collection(): void
    {
        $user = User::create([
            'username' => 'sari_fp',
            'name'     => 'Sari Indah',
            'email'    => 'sari@flipplay.id',
            'plan'     => 'Free',
            'password' => 'password123',
        ]);

        $media = Media::create([
            'title'        => 'One Piece',
            'type'         => 'Manga',
            'genre'        => 'Adventure',
            'release_year' => 1997,
            'rating'       => 9.2,
        ]);

        $user->media()->attach($media->id);

        $response = $this->withToken($this->tokenFor($user))->getJson("/api/users/{$user->id}/collection");

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.title', 'One Piece');
    }

    public function test_can_remove_media_from_user_collection(): void
    {
        $user = User::create([
            'username' => 'sari_fp',
            'name'     => 'Sari Indah',
            'email'    => 'sari@flipplay.id',
            'plan'     => 'Free',
            'password' => 'password123',
        ]);

        $media = Media::create([
            'title'        => 'One Piece',
            'type'         => 'Manga',
            'genre'        => 'Adventure',
            'release_year' => 1997,
            'rating'       => 9.2,
        ]);

        $user->media()->attach($media->id);

        $response = $this->withToken($this->tokenFor($user))->deleteJson("/api/users/{$user->id}/collection/{$media->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('message', "Media 'One Piece' berhasil dihapus dari koleksi pengguna");

        $this->assertDatabaseMissing('media_user', [
            'user_id'  => $user->id,
            'media_id' => $media->id,
        ]);
    }

    public function test_cannot_remove_media_not_in_user_collection(): void
    {
        $user = User::create([
            'username' => 'sari_fp',
            'name'     => 'Sari Indah',
            'email'    => 'sari@flipplay.id',
            'plan'     => 'Free',
            'password' => 'password123',
        ]);

        $media = Media::create([
            'title'        => 'Monster',
            'type'         => 'Manga',
            'genre'        => 'Psychological',
            'release_year' => 1994,
            'rating'       => 9.1,
        ]);

        // Media was never added to Sari's collection
        $response = $this->withToken($this->tokenFor($user))->deleteJson("/api/users/{$user->id}/collection/{$media->id}");

        $response->assertStatus(404)
                 ->assertJsonPath('message', 'Media tidak ditemukan di dalam koleksi pengguna');
    }
}
