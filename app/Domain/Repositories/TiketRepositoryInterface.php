<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Tiket;
use DateTimeImmutable;

interface TiketRepositoryInterface
{
    public function cari(string $idTiket): ?Tiket;

    /**
     * Menandai tiket terpakai hanya jika masih aktif dan belum lewat masa berlakunya.
     * Atomik: dua petugas yang menekan bersamaan tidak bisa memakai tiket yang sama dua kali (BR-06).
     */
    public function tandaiTerpakai(string $idTiket, DateTimeImmutable $sekarang): bool;
}
