<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::updateOrCreate(
            ['username' => 'creator_fp'],
            [
                'name'     => 'FlipPlay Creator',
                'email'    => 'creator@flipplay.id',
                'plan'     => 'Premium',
                'role'     => User::ROLE_CREATOR,
                'password' => 'password123',
            ]
        );

        $aldi = User::updateOrCreate(
            ['username' => 'aldi_fp'],
            [
                'name'     => 'Aldi Pratama',
                'email'    => 'aldi@flipplay.id',
                'plan'     => 'Premium',
                'role'     => User::ROLE_USER,
                'password' => 'password123',
            ]
        );

        $sari = User::updateOrCreate(
            ['username' => 'sari_fp'],
            [
                'name'     => 'Sari Indah',
                'email'    => 'sari@flipplay.id',
                'plan'     => 'Free',
                'role'     => User::ROLE_USER,
                'password' => 'password123',
            ]
        );

        $mediaData = [
            [
                'title'        => 'Steins;Gate',
                'type'         => 'Anime',
                'genre'        => 'Sci-Fi',
                'release_year' => 2011,
                'rating'       => 9.1,
                'creator'      => 'White Fox',
                'status'       => 'Completed',
            ],
            [
                'title'        => 'Demon Slayer: Kimetsu no Yaiba',
                'type'         => 'Anime',
                'genre'        => 'Action',
                'release_year' => 2019,
                'rating'       => 8.7,
                'creator'      => 'Ufotable',
                'status'       => 'Completed',
            ],
            [
                'title'        => 'Attack on Titan',
                'type'         => 'Anime',
                'genre'        => 'Action',
                'release_year' => 2013,
                'rating'       => 9.0,
                'creator'      => 'WIT Studio / MAPPA',
                'status'       => 'Completed',
            ],
            [
                'title'        => 'Berserk',
                'type'         => 'Manga',
                'genre'        => 'Dark Fantasy',
                'release_year' => 1989,
                'rating'       => 9.4,
                'creator'      => 'Kentaro Miura',
                'status'       => 'Ongoing',
            ],
            [
                'title'        => 'One Piece',
                'type'         => 'Manga',
                'genre'        => 'Adventure',
                'release_year' => 1997,
                'rating'       => 9.2,
                'creator'      => 'Eiichiro Oda',
                'status'       => 'Ongoing',
            ],
            [
                'title'        => 'Monster',
                'type'         => 'Manga',
                'genre'        => 'Psychological',
                'release_year' => 1994,
                'rating'       => 9.1,
                'creator'      => 'Naoki Urasawa',
                'status'       => 'Completed',
            ],
            [
                'title'        => 'Re:Zero - Starting Life in Another World',
                'type'         => 'Novel',
                'genre'        => 'Isekai',
                'release_year' => 2014,
                'rating'       => 8.5,
                'creator'      => 'Tappei Nagatsuki',
                'status'       => 'Ongoing',
            ],
            [
                'title'        => 'Overlord',
                'type'         => 'Novel',
                'genre'        => 'Fantasy',
                'release_year' => 2012,
                'rating'       => 8.3,
                'creator'      => 'Kugane Maruyama',
                'status'       => 'Completed',
            ],
            [
                'title'        => 'Sword Art Online',
                'type'         => 'Novel',
                'genre'        => 'Sci-Fi',
                'release_year' => 2009,
                'rating'       => 7.6,
                'creator'      => 'Reki Kawahara',
                'status'       => 'Completed',
            ],
        ];

        $createdMedia = [];
        foreach ($mediaData as $data) {
            $data['user_id'] = $creator->id;
            $createdMedia[$data['title']] = Media::updateOrCreate(
                ['title' => $data['title']],
                $data
            );
        }

        $aldi->media()->syncWithoutDetaching([
            $createdMedia['Steins;Gate']->id,
            $createdMedia['Demon Slayer: Kimetsu no Yaiba']->id,
            $createdMedia['Berserk']->id,
            $createdMedia['Re:Zero - Starting Life in Another World']->id,
        ]);

        $sari->media()->syncWithoutDetaching([
            $createdMedia['One Piece']->id,
            $createdMedia['Monster']->id,
        ]);
    }
}
