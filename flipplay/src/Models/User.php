<?php

namespace FlipPlay\Models;

class User
{
    private int    $id;
    private string $username;
    private string $email;
    private string $plan;
    private array  $collection;

    public function __construct(
        int    $id,
        string $username,
        string $email,
        string $plan = 'Free'
    ) {
        $this->id         = $id;
        $this->username   = $username;
        $this->email      = $email;
        $this->plan       = $plan;
        $this->collection = [];
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPlan(): string
    {
        return $this->plan;
    }

    public function addToCollection(Media $media): bool
    {
        foreach ($this->collection as $item) {
            if ($item->getId() === $media->getId()) {
                return false;
            }
        }
        $this->collection[] = $media;
        return true;
    }

    public function removeFromCollection(int $mediaId): bool
    {
        foreach ($this->collection as $index => $item) {
            if ($item->getId() === $mediaId) {
                array_splice($this->collection, $index, 1);
                return true;
            }
        }
        return false;
    }

    public function getCollection(): array
    {
        return $this->collection;
    }

    public function getTotalCollection(): int
    {
        return count($this->collection);
    }

    public function getProfileSummary(): string
    {
        return implode("\n", [
            "  Username  : {$this->username}",
            "  Email     : {$this->email}",
            "  Plan      : {$this->plan}",
            "  Koleksi   : {$this->getTotalCollection()} item",
        ]);
    }
}
