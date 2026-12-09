<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Entities\ProdukUmkm;
use App\Domain\Entities\Wisata;
use App\Domain\Repositories\WisataRepositoryInterface;

final class InMemoryWisataRepository implements WisataRepositoryInterface
{
    /** @var array<int,Wisata> */
    private array $data = [];

    /** Berisi enam destinasi dan satu produk UMKM (Tenun Gelo di Tomia), sama dengan data seeder. */
    public static function berisiDataWakaloka(): self
    {
        $r = new self();
        $d = [
            [1, 'Tomia Puncak Khayangan', 25000, [new ProdukUmkm(1, 1, 'Tenun Gelo', 190000)]],
            [2, 'Mangrove Sombano', 25000, []], [3, 'Pantai Pulau Anano', 59000, []],
            [4, 'Pulau Binongko', 50000, []], [5, 'Pulau Hoga', 150000, []], [6, 'Goa Kontamale', 20000, []],
        ];
        foreach ($d as [$id, $nama, $harga, $produk]) {
            $r->data[$id] = new Wisata($id, $nama, 'Kategori', 'Deskripsi', $harga, 5.0, 'foto.jpg', $produk);
        }

        return $r;
    }

    public function semua(?string $kataKunci = null): array
    {
        return array_values(array_filter($this->data, fn (Wisata $w) => ! $kataKunci || stripos($w->nama, $kataKunci) !== false));
    }

    public function cari(int $idWisata): ?Wisata
    {
        return $this->data[$idWisata] ?? null;
    }
}
