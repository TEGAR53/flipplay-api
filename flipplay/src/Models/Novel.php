<?php

namespace FlipPlay\Models;

class Novel extends Media
{
    private int    $totalVolumes;
    private string $author;
    private string $illustrator;
    private string $status;

    public function __construct(
        int    $id,
        string $title,
        string $genre,
        int    $releaseYear,
        float  $rating,
        int    $totalVolumes,
        string $author,
        string $illustrator = '-',
        string $status = 'Completed'
    ) {
        parent::__construct($id, $title, $genre, $releaseYear, $rating);
        $this->totalVolumes = $totalVolumes;
        $this->author       = $author;
        $this->illustrator  = $illustrator;
        $this->status       = $status;
    }

    public function getTotalVolumes(): int
    {
        return $this->totalVolumes;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getIllustrator(): string
    {
        return $this->illustrator;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getMediaType(): string
    {
        return 'Novel';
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
            "  Total Volume   : {$this->totalVolumes} vol",
            "  Author         : {$this->author}",
            "  Illustrator    : {$this->illustrator}",
            "  Status         : {$this->status}",
        ]);
    }
}
