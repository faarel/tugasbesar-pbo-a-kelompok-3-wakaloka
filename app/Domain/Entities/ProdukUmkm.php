<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class ProdukUmkm
{
    public function __construct(
        public readonly int $id,
        public readonly int $idWisata,
        public readonly string $nama,
        public readonly int $harga,
    ) {
    }

    public function toArray(): array
    {
        return ['id_produk' => $this->id, 'nama_produk' => $this->nama, 'harga' => $this->harga];
    }
}
