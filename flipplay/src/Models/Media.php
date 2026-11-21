<?php

namespace FlipPlay\Models;

abstract class Media
{
    protected int    $id;
    protected string $title;
    protected string $genre;
    protected int    $releaseYear;
    protected float  $rating;

    public function __construct(
        int    $id,
        string $title,
        string $genre,
        int    $releaseYear,
        float  $rating
    ) {
        $this->id          = $id;
        $this->title       = $title;
        $this->genre       = $genre;
        $this->releaseYear = $releaseYear;
        $this->rating      = $rating;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function getReleaseYear(): int
    {
        return $this->releaseYear;
    }

    public function getRating(): float
    {
        return $this->rating;
    }

    abstract public function getMediaType(): string;

    abstract public function getDetail(): string;

    public function getSummary(): string
    {
        return sprintf(
            "[%s] #%d %-35s | Genre: %-15s | %d | ★ %.1f",
            $this->getMediaType(),
            $this->id,
            $this->title,
            $this->genre,
            $this->releaseYear,
            $this->rating
        );
    }
}
