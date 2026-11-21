<?php

namespace FlipPlay\Services;

use FlipPlay\Models\{Media, User};
use FlipPlay\Repositories\MediaRepository;

class LibraryService
{
    private MediaRepository $repository;

    public function __construct(MediaRepository $repository)
    {
        $this->repository = $repository;
    }

    public function addMedia(Media $media): string
    {
        $this->repository->add($media);
        return "✔ Media \"{$media->getTitle()}\" [{$media->getMediaType()}] berhasil ditambahkan ke library.";
    }

    public function getAllMedia(): array
    {
        return $this->repository->getAll();
    }

    public function searchByTitle(string $keyword): array
    {
        return $this->repository->findByTitle($keyword);
    }

    public function searchByGenre(string $genre): array
    {
        return $this->repository->findByGenre($genre);
    }

    public function getMediaDetail(int $id): ?Media
    {
        return $this->repository->findById($id);
    }

    public function getTotalMedia(): int
    {
        return $this->repository->count();
    }

    public function addToUserCollection(User $user, int $mediaId): string
    {
        $media = $this->repository->findById($mediaId);

        if ($media === null) {
            return "✘ Media dengan ID #{$mediaId} tidak ditemukan di library.";
        }

        $result = $user->addToCollection($media);

        if (!$result) {
            return "⚠ \"{$media->getTitle()}\" sudah ada di koleksi {$user->getUsername()}.";
        }

        return "✔ \"{$media->getTitle()}\" berhasil ditambahkan ke koleksi {$user->getUsername()}.";
    }

    public function removeFromUserCollection(User $user, int $mediaId): string
    {
        $result = $user->removeFromCollection($mediaId);

        return $result
            ? "✔ Media #$mediaId berhasil dihapus dari koleksi {$user->getUsername()}."
            : "✘ Media #$mediaId tidak ditemukan di koleksi {$user->getUsername()}.";
    }
}
