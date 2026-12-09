<?php

declare(strict_types=1);

namespace App\Domain\Entities;

final class Wisata
{
    /** @param list<ProdukUmkm> $produk */
    public function __construct(
        public readonly int $id,
        public readonly string $nama,
        public readonly string $kategori,
        public readonly string $deskripsi,
        public readonly int $hargaTiket,
        public readonly float $rating,
        public readonly string $foto,
        public readonly array $produk = [],
    ) {
    }

    /** BR-02: produk hanya boleh dari destinasi yang sama, jadi pencarian dibatasi pada produk milik destinasi ini. */
    public function produkDenganId(int $idProduk): ?ProdukUmkm
    {
        foreach ($this->produk as $p) {
            if ($p->id === $idProduk) {
                return $p;
            }
        }

        return null;
    }

    public function toArray(): array
    {
        return [
            'id_wisata' => $this->id,
            'nama_wisata' => $this->nama,
            'kategori' => $this->kategori,
            'deskripsi' => $this->deskripsi,
            'harga_tiket' => $this->hargaTiket,
            'rating' => $this->rating,
            'foto' => $this->foto,
            'produk_umkm' => array_map(fn (ProdukUmkm $p) => $p->toArray(), $this->produk),
        ];
    }
}
