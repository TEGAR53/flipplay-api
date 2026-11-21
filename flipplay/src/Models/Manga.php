<?php

namespace FlipPlay\Models;

class Manga extends Media
{
    private int    $totalChapters;
    private string $author;
    private string $publisher;
    private string $status;

    public function __construct(
        int    $id,
        string $title,
        string $genre,
        int    $releaseYear,
        float  $rating,
        int    $totalChapters,
        string $author,
        string $publisher,
        string $status = 'Completed'
    ) {
        parent::__construct($id, $title, $genre, $releaseYear, $rating);
        $this->totalChapters = $totalChapters;
        $this->author        = $author;
        $this->publisher     = $publisher;
        $this->status        = $status;
    }

    public function getTotalChapters(): int
    {
        return $this->totalChapters;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getPublisher(): string
    {
        return $this->publisher;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMediaType(): string
    {
        return 'Manga';
    }

    public function getDetail(): string
    {
        return implode("\n", [
            "  Tipe           : {$this->getMediaType()}",
            "  ID             : {$this->id}",
            "  Judul          : {$this->title}",
            "  Genre          : {$this->genre}",
            "  Tahun Rilis    : {$this->releaseYear}",
            "  Rating         : ★ {$this->rating}/10",
            "  Total Chapter  : {$this->totalChapters} ch",
            "  Author         : {$this->author}",
            "  Publisher      : {$this->publisher}",
            "  Status         : {$this->status}",
        ]);
    }
}
