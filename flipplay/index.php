<?php

declare(strict_types=1);

require_once __DIR__ . '/autoload.php';

use FlipPlay\Models\{Anime, Manga, Novel, User};
use FlipPlay\Repositories\MediaRepository;
use FlipPlay\Services\{LibraryService, DisplayService};

$display    = new DisplayService(lineWidth: 70);
$repository = new MediaRepository(startId: 1);
$library    = new LibraryService($repository);

$display->header('FLIPPLAY — Media Engine Simulation');
$display->step(1, 'Menambahkan Media ke dalam Library');

$mediaList = [
    new Anime(1, 'Attack on Titan',          'Action / Dark Fantasy', 2013, 9.0, 87,  'MAPPA',           'Completed'),
    new Anime(2, 'Demon Slayer',              'Action / Supernatural', 2019, 8.7, 44,  'ufotable',        'Ongoing'),
    new Anime(3, 'Steins;Gate',              'Sci-Fi / Thriller',     2011, 9.1, 24,  'White Fox',       'Completed'),
    new Manga(4, 'One Piece',                 'Adventure / Fantasy',   1997, 9.2, 1110,'Eiichiro Oda',   'Shueisha',   'Ongoing'),
    new Manga(5, 'Berserk',                   'Dark Fantasy / Action', 1989, 9.4, 374, 'Kentaro Miura',  'Hakusensha', 'Hiatus'),
    new Manga(6, 'Chainsaw Man',              'Action / Horror',       2018, 8.8, 191, 'Tatsuki Fujimoto','Shueisha',  'Ongoing'),
    new Novel(7, 'Sword Art Online',          'Isekai / Sci-Fi',       2009, 7.8, 27,  'Reki Kawahara',  'abec',       'Ongoing'),
    new Novel(8, 'No Game No Life',           'Isekai / Fantasy',      2012, 8.4, 12,  'Yuu Kamiya',     'Yuu Kamiya', 'Ongoing'),
    new Novel(9, 'Re:Zero',                   'Isekai / Psychological',2014, 8.6, 38,  'Tappei Nagatsuki','Shin Otsuka','Ongoing'),
];

foreach ($mediaList as $media) {
    $display->success($library->addMedia($media));
}

$display->newLine();
$display->info("Total media dalam library: {$library->getTotalMedia()} item");

$display->step(2, 'Daftar Semua Media yang Tersedia');

$allMedia = $library->getAllMedia();
foreach ($allMedia as $media) {
    echo "  " . $media->getSummary() . "\n";
}

$display->step(3, 'Mencari Media Berdasarkan Judul');

$keywords = ['demon', 'berserk', 're:zero'];

foreach ($keywords as $kw) {
    $display->newLine();
    $display->info("Pencarian judul → \"{$kw}\"");

    $results = $library->searchByTitle($kw);

    if (empty($results)) {
        $display->warning("  Tidak ada hasil untuk \"{$kw}\".");
        continue;
    }

    foreach ($results as $item) {
        echo "    → " . $item->getSummary() . "\n";
    }
}

$display->newLine();
$display->subHeader('Pencarian Berdasarkan Genre: "Action"');

$genreResults = $library->searchByGenre('action');
foreach ($genreResults as $item) {
    echo "  → " . $item->getSummary() . "\n";
}

$display->step(4, 'Detail Informasi Media');

$detailIds = [3, 5, 9];

foreach ($detailIds as $id) {
    $media = $library->getMediaDetail($id);

    if ($media === null) {
        $display->warning("Media #$id tidak ditemukan.");
        continue;
    }

    $display->newLine();
    echo "  ┌─ Detail Media #$id " . str_repeat('─', 47) . "\n";
    echo $media->getDetail() . "\n";
    echo "  └" . str_repeat('─', 68) . "\n";
}

$display->step(5, 'Koleksi Media Pengguna');

$user1 = new User(1, 'aldi_fp',   'aldi@flipplay.id',   'Premium');
$user2 = new User(2, 'sari_fp',   'sari@flipplay.id',   'Free');

$display->newLine();
$display->subHeader("Koleksi — {$user1->getUsername()} ({$user1->getPlan()})");

foreach ([1, 3, 5, 7] as $id) {
    $display->success($library->addToUserCollection($user1, $id));
}
$display->success($library->addToUserCollection($user1, 3));

$display->newLine();
$display->subHeader("Koleksi — {$user2->getUsername()} ({$user2->getPlan()})");

foreach ([2, 4, 6] as $id) {
    $display->success($library->addToUserCollection($user2, $id));
}
$display->success($library->addToUserCollection($user2, 99));

$display->newLine();
$display->subHeader("Daftar Koleksi Milik {$user1->getUsername()}");
$display->raw($user1->getProfileSummary());
$display->newLine();

foreach ($user1->getCollection() as $item) {
    echo "  → " . $item->getSummary() . "\n";
}

$display->newLine();
$display->success($library->removeFromUserCollection($user1, 7));
$display->info("Koleksi {$user1->getUsername()} setelah penghapusan: {$user1->getTotalCollection()} item");

$display->newLine();
$display->subHeader("Daftar Koleksi Milik {$user2->getUsername()}");
$display->raw($user2->getProfileSummary());
$display->newLine();

foreach ($user2->getCollection() as $item) {
    echo "  → " . $item->getSummary() . "\n";
}

$display->header('Simulasi Selesai');
$display->newLine();
$display->info("Total media di library  : {$library->getTotalMedia()} item");
$display->info("Total koleksi {$user1->getUsername()}  : {$user1->getTotalCollection()} item");
$display->info("Total koleksi {$user2->getUsername()}  : {$user2->getTotalCollection()} item");
$display->newLine();
$display->raw(str_repeat('═', 70));
$display->raw('  FlipPlay Engine — Demo Praktikum OOP PHP');
$display->raw(str_repeat('═', 70));
echo "\n";
