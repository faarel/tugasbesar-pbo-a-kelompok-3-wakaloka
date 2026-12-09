<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class ProdukBukanMilikWisataException extends WakalokaException
{
    public function __construct(public readonly int $idProduk, public readonly int $idWisata)
    {
        parent::__construct("Produk UMKM {$idProduk} tidak dijual di destinasi {$idWisata}.");
    }

    public function status(): int
    {
        return 422;
    }

    public function kode(): string
    {
        return 'produk_bukan_milik_wisata';
    }

    public function data(): array
    {
        return ['id_produk' => $this->idProduk, 'id_wisata' => $this->idWisata];
    }
}
