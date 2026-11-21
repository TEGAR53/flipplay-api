<?php

namespace FlipPlay\Repositories;

use FlipPlay\Models\Media;

class MediaRepository
{
    private array $items = [];
    private int   $nextId;

    public function __construct(int $startId = 1)
    {
        $this->nextId = $startId;
    }

    public function add(Media $media): void
    {
        $this->items[$media->getId()] = $media;
        if ($media->getId() >= $this->nextId) {
            $this->nextId = $media->getId() + 1;
        }
    }

    public function findById(int $id): ?Media
    {
        return $this->items[$id] ?? null;
    }

    public function findByTitle(string $keyword): array
    {
        $keyword = mb_strtolower(trim($keyword));
        return array_values(
            array_filter(
                $this->items,
                fn(Media $m) => str_contains(mb_strtolower($m->getTitle()), $keyword)
            )
        );
    }

    public function findByGenre(string $genre): array
    {
        $genre = mb_strtolower(trim($genre));
        return array_values(
            array_filter(
                $this->items,
                fn(Media $m) => str_contains(mb_strtolower($m->getGenre()), $genre)
            )
        );
    }

    public function getAll(): array
    {
        return array_values($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getNextId(): int
    {
        return $this->nextId;
    }
}
