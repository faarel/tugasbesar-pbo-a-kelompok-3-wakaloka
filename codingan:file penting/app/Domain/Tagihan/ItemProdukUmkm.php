<?php

declare(strict_types=1);

namespace App\Domain\Tagihan;

/** Baris produk UMKM: harga produk × jumlah produk. */
final class ItemProdukUmkm extends ItemTagihan
{
    public function __construct(
        private int $idProduk,
        string $nama,
        int $hargaSatuan,
        int $jumlah,
    ) {
        parent::__construct($nama, $hargaSatuan, $jumlah);
    }

    public function idProduk(): int
    {
        return $this->idProduk;
    }

    public function jenis(): string
    {
        return 'produk_umkm';
    }
}
