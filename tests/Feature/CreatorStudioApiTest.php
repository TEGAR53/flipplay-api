<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class CreatorStudioApiTest extends TestCase
{
    use RefreshDatabase;

    private function tokenFor(User $user): string
    {
        return JWTAuth::fromUser($user);
    }

    private function fakePng(string $filename = 'cover.png', int $extraBytes = 0): UploadedFile
    {
        // Valid 1x1 transparent PNG
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        if ($extraBytes > 0) {
            $png .= str_repeat("\0", $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($filename, $png);
    }

    public function test_unauthenticated_request_to_creator_studio_is_rejected(): void
    {
        $media = Media::create([
            'title'        => 'Steins;Gate',
            'type'         => 'Anime',
            'genre'        => 'Sci-Fi',
            'release_year' => 2011,
            'rating'       => 9.1,
        ]);

        $this->getJson('/api/creator-studio/media')->assertStatus(401);
        $this->postJson('/api/creator-studio/media', [])->assertStatus(401);
        $this->getJson("/api/creator-studio/media/{$media->id}")->assertStatus(401);
        $this->patchJson("/api/creator-studio/media/{$media->id}", [])->assertStatus(401);
        $this->deleteJson("/api/creator-studio/media/{$media->id}")->assertStatus(401);
        $this->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [])->assertStatus(401);
    }

    public function test_user_role_is_forbidden_from_all_creator_studio_endpoints(): void
    {
        $normalUser = User::factory()->create(['role' => 'user']);
        $token = $this->tokenFor($normalUser);

        $media = Media::create([
            'title'        => 'Steins;Gate',
            'type'         => 'Anime',
            'genre'        => 'Sci-Fi',
            'release_year' => 2011,
            'rating'       => 9.1,
        ]);

        $this->withToken($token)->getJson('/api/creator-studio/media')->assertStatus(403);
        $this->withToken($token)->postJson('/api/creator-studio/media', [
            'title'        => 'Blocked Anime',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2024,
            'rating'       => 8.0,
        ])->assertStatus(403);
        $this->withToken($token)->getJson("/api/creator-studio/media/{$media->id}")->assertStatus(403);
        $this->withToken($token)->patchJson("/api/creator-studio/media/{$media->id}", ['rating' => 9.5])->assertStatus(403);
        $this->withToken($token)->deleteJson("/api/creator-studio/media/{$media->id}")->assertStatus(403);
        $this->withToken($token)->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [])->assertStatus(403);
    }

    public function test_creator_can_create_media_with_thumbnail_stored_on_public_disk(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();
        $token = $this->tokenFor($creator);

        $file = $this->fakePng('cover.png');

        $response = $this->withToken($token)->post('/api/creator-studio/media', [
            'title'        => 'Frieren: Beyond Journey\'s End',
            'type'         => 'Anime',
            'genre'        => 'Fantasy',
            'release_year' => 2023,
            'rating'       => 9.3,
            'creator'      => 'Madhouse',
            'status'       => 'Completed',
            'thumbnail'    => $file,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Frieren: Beyond Journey\'s End')
            ->assertJsonPath('data.created_by', $creator->id);

        $thumbnailPath = $response->json('data.thumbnail');
        $thumbnailUrl = $response->json('data.thumbnail_url');

        $this->assertNotNull($thumbnailPath);
        $this->assertStringContainsString('/storage/' . $thumbnailPath, $thumbnailUrl);
        Storage::disk('public')->assertExists($thumbnailPath);
    }

    public function test_creator_can_upload_and_replace_thumbnail_via_dedicated_endpoint(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();
        $token = $this->tokenFor($creator);

        $oldPath = $this->fakePng('old.png')->store('thumbnails', 'public');

        $media = Media::create([
            'title'        => 'Vinland Saga',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2019,
            'rating'       => 8.8,
            'thumbnail'    => $oldPath,
            'user_id'      => $creator->id,
        ]);

        $newFile = $this->fakePng('new_cover.png');

        $response = $this->withToken($token)->post("/api/creator-studio/media/{$media->id}/thumbnail", [
            'thumbnail' => $newFile,
        ], ['Accept' => 'application/json']);

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Thumbnail konten berhasil diunggah');

        $newPath = $response->json('data.thumbnail');
        $this->assertNotEquals($oldPath, $newPath);
        $this->assertStringContainsString('/storage/' . $newPath, $response->json('thumbnail_url'));

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($newPath);
    }

    public function test_thumbnail_upload_validates_file_type_and_size(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();
        $token = $this->tokenFor($creator);

        $media = Media::create([
            'title'        => 'Mob Psycho 100',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2016,
            'rating'       => 8.9,
            'user_id'      => $creator->id,
        ]);

        // Missing file
        $this->withToken($token)
            ->postJson("/api/creator-studio/media/{$media->id}/thumbnail", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);

        // Invalid MIME type (PDF)
        $pdfFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->withToken($token)
            ->post("/api/creator-studio/media/{$media->id}/thumbnail", [
                'thumbnail' => $pdfFile,
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);

        // Oversized image (> 2048 KB = 2097152 bytes)
        $largeImage = $this->fakePng('huge.png', 2200 * 1024);
        $this->withToken($token)
            ->post("/api/creator-studio/media/{$media->id}/thumbnail", [
                'thumbnail' => $largeImage,
            ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['thumbnail']);
    }

    public function test_creator_can_update_and_delete_media_with_thumbnail_cleanup(): void
    {
        Storage::fake('public');

        $creator = User::factory()->creator()->create();
        $token = $this->tokenFor($creator);

        $thumbPath = $this->fakePng('poster.png')->store('thumbnails', 'public');

        $media = Media::create([
            'title'        => 'Pluto',
            'type'         => 'Anime',
            'genre'        => 'Mystery',
            'release_year' => 2023,
            'rating'       => 8.5,
            'thumbnail'    => $thumbPath,
            'user_id'      => $creator->id,
        ]);

        $this->withToken($token)
            ->patchJson("/api/creator-studio/media/{$media->id}", [
                'rating' => 8.9,
                'status' => 'Completed',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.rating', 8.9);

        $this->withToken($token)
            ->deleteJson("/api/creator-studio/media/{$media->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', 'Media berhasil dihapus dari sistem FlipPlay');

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($thumbPath);
    }

    public function test_seeder_creates_creator_and_user_accounts_that_can_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'creator@flipplay.id',
            'role'  => 'creator',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'aldi@flipplay.id',
            'role'  => 'user',
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email'    => 'creator@flipplay.id',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('user.role', 'creator');

        $token = $loginResponse->json('access_token');

        $this->withToken($token)
            ->getJson('/api/creator-studio/media')
            ->assertStatus(200);
    }
}
