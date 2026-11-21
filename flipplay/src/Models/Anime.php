<?php

namespace FlipPlay\Models;

class Anime extends Media
{
    private int    $totalEpisodes;
    private string $studio;
    private string $status;

    public function __construct(
        int    $id,
        string $title,
        string $genre,
        int    $releaseYear,
        float  $rating,
        int    $totalEpisodes,
        string $studio,
        string $status = 'Completed'
    ) {
        parent::__construct($id, $title, $genre, $releaseYear, $rating);
        $this->totalEpisodes = $totalEpisodes;
        $this->studio        = $studio;
        $this->status        = $status;
    }

    public function getTotalEpisodes(): int
    {
        return $this->totalEpisodes;
    }

    public function getStudio(): string
    {
        return $this->studio;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMediaType(): string
    {
        return 'Anime';
    }

    public function getDetail(): string
    {
        return implode("\n", [
            "  Tipe          : {$this->getMediaType()}",
            "  ID            : {$this->id}",
            "  Judul         : {$this->title}",
            "  Genre         : {$this->genre}",
            "  Tahun Rilis   : {$this->releaseYear}",
            "  Rating        : ★ {$this->rating}/10",
            "  Total Episode : {$this->totalEpisodes} eps",
            "  Studio        : {$this->studio}",
            "  Status        : {$this->status}",
        ]);
    }
}
