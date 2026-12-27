<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    private function creatorToken(): string
    {
        $creator = User::factory()->creator()->create();

        return JWTAuth::fromUser($creator);
    }

    public function test_can_list_all_media(): void
    {
        Media::create([
            'title'        => 'Jujutsu Kaisen',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2020,
            'rating'       => 8.6,
            'creator'      => 'MAPPA',
            'status'       => 'Ongoing',
        ]);

        $response = $this->getJson('/api/media');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'title', 'type', 'genre', 'release_year', 'rating', 'creator', 'status', 'thumbnail_url']
                     ],
                     'links',
                     'meta',
                 ]);
    }

    public function test_can_filter_media_by_title(): void
    {
        Media::create([
            'title'        => 'Demon Slayer',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2019,
            'rating'       => 8.7,
        ]);
        Media::create([
            'title'        => 'Berserk',
            'type'         => 'Manga',
            'genre'        => 'Dark Fantasy',
            'release_year' => 1989,
            'rating'       => 9.4,
        ]);

        $response = $this->getJson('/api/media?title=Demon');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonPath('data.0.title', 'Demon Slayer');
    }

    public function test_can_create_media_successfully(): void
    {
        $payload = [
            'title'        => 'Chainsaw Man',
            'type'         => 'Anime',
            'genre'        => 'Action Horror',
            'release_year' => 2022,
            'rating'       => 8.5,
            'creator'      => 'MAPPA',
            'status'       => 'Completed',
        ];

        $response = $this->withToken($this->creatorToken())
                         ->postJson('/api/creator-studio/media', $payload);

        $response->assertStatus(201)
                 ->assertJsonPath('data.title', 'Chainsaw Man')
                 ->assertJsonPath('data.rating', 8.5);

        $this->assertDatabaseHas('media', ['title' => 'Chainsaw Man']);
    }

    public function test_cannot_create_media_with_missing_title(): void
    {
        $payload = [
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2022,
            'rating'       => 8.5,
        ];

        $response = $this->withToken($this->creatorToken())
                         ->postJson('/api/creator-studio/media', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title'])
                 ->assertJsonFragment(['title' => ['Judul media wajib diisi.']]);
    }

    public function test_cannot_create_media_with_duplicate_title(): void
    {
        Media::create([
            'title'        => 'One Piece',
            'type'         => 'Manga',
            'genre'        => 'Adventure',
            'release_year' => 1997,
            'rating'       => 9.2,
        ]);

        $payload = [
            'title'        => 'One Piece',
            'type'         => 'Anime',
            'genre'        => 'Adventure',
            'release_year' => 1999,
            'rating'       => 9.0,
        ];

        $response = $this->withToken($this->creatorToken())
                         ->postJson('/api/creator-studio/media', $payload);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['title'])
                 ->assertJsonFragment(['title' => ['Judul media sudah terdaftar di sistem.']]);
    }

    public function test_can_show_media_details_with_collected_users(): void
    {
        $media = Media::create([
            'title'        => 'Steins;Gate',
            'type'         => 'Anime',
            'genre'        => 'Sci-Fi',
            'release_year' => 2011,
            'rating'       => 9.1,
        ]);

        $user = User::create([
            'username' => 'okabe_rintarou',
            'name'     => 'Rintarou Okabe',
            'email'    => 'okabe@futuregadget.lab',
            'plan'     => 'Premium',
        ]);

        $user->media()->attach($media->id);

        $response = $this->getJson("/api/media/{$media->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('data.id', $media->id)
                 ->assertJsonPath('data.title', 'Steins;Gate')
                 ->assertJsonPath('data.collected_by.0.username', 'okabe_rintarou');
    }

    public function test_can_update_media(): void
    {
        $media = Media::create([
            'title'        => 'Solo Leveling',
            'type'         => 'Manhwa',
            'genre'        => 'Action',
            'release_year' => 2018,
            'rating'       => 8.4,
        ]);

        $response = $this->withToken($this->creatorToken())
                         ->patchJson("/api/creator-studio/media/{$media->id}", [
                             'rating' => 8.9,
                             'status' => 'Completed',
                         ]);

        $response->assertStatus(200)
                 ->assertJsonPath('data.rating', 8.9)
                 ->assertJsonPath('data.status', 'Completed');

        $this->assertDatabaseHas('media', [
            'id'     => $media->id,
            'rating' => 8.9,
        ]);
    }

    public function test_can_delete_media(): void
    {
        $media = Media::create([
            'title'        => 'Media to Delete',
            'type'         => 'Novel',
            'genre'        => 'Fantasy',
            'release_year' => 2020,
            'rating'       => 7.0,
        ]);

        $response = $this->withToken($this->creatorToken())
                         ->deleteJson("/api/creator-studio/media/{$media->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('message', 'Media berhasil dihapus dari sistem FlipPlay');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }
}
