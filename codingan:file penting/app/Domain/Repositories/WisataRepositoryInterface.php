<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Wisata;

interface WisataRepositoryInterface
{
    /** @return list<Wisata> */
    public function semua(?string $kataKunci = null): array;

    public function cari(int $idWisata): ?Wisata;
}
