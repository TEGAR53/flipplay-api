<?php

namespace Tests\Feature;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_web_media_page_displays_media_and_thumbnail_links(): void
    {
        Media::create([
            'title'        => 'Media With File',
            'type'         => 'Anime',
            'genre'        => 'Action',
            'release_year' => 2024,
            'rating'       => 9.0,
            'creator'      => 'MAPPA',
            'status'       => 'Completed',
            'thumbnail'    => 'thumbnails/sample.png',
        ]);

        Media::create([
            'title'        => 'Media Without File',
            'type'         => 'Manga',
            'genre'        => 'Fantasy',
            'release_year' => 2020,
            'rating'       => 8.2,
            'creator'      => 'Author',
            'status'       => 'Ongoing',
        ]);

        $response = $this->get('/media');

        $response->assertStatus(200)
            ->assertSee('Daftar Media FlipPlay')
            ->assertSee('Media With File')
            ->assertSee('Buka File')
            ->assertSee('storage/thumbnails/sample.png')
            ->assertSee('Media Without File')
            ->assertSee('Tidak ada');
    }
}
