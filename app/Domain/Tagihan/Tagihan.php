<?php

declare(strict_types=1);

namespace App\Domain\Tagihan;

use App\Domain\Contracts\DapatDihitung;

/**
 * Tagihan memiliki baris-barisnya (komposisi): item dibuat di dalam Tagihan dan tidak hidup di luarnya.
 * Rumus (BR-03): total = harga tiket × jumlah orang + jumlah seluruh (harga produk × jumlah produk).
 */
final class Tagihan implements DapatDihitung
{
    /** @var list<ItemTagihan> */
    private array $items = [];

    private function __construct()
    {
    }

    public static function untuk(string $namaWisata, int $hargaTiket, int $jumlahOrang): self
    {
        $tagihan = new self();
        $tagihan->items[] = new ItemTiket($namaWisata, $hargaTiket, $jumlahOrang);

        return $tagihan;
    }

    public function tambahProduk(int $idProduk, string $nama, int $harga, int $jumlah): void
    {
        if ($jumlah > 0) {
            $this->items[] = new ItemProdukUmkm($idProduk, $nama, $harga, $jumlah);
        }
    }

    /** @return list<ItemTagihan> */
    public function items(): array
    {
        return $this->items;
    }

    /** @return list<ItemProdukUmkm> */
    public function produk(): array
    {
        return array_values(array_filter($this->items, fn (ItemTagihan $i) => $i instanceof ItemProdukUmkm));
    }

    public function hargaTiket(): int
    {
        return $this->items[0]->hargaSatuan();
    }

    public function jumlahOrang(): int
    {
        return $this->items[0]->jumlah();
    }

    public function subtotal(): int
    {
        return array_sum(array_map(fn (DapatDihitung $i) => $i->subtotal(), $this->items));
    }

    public function deskripsi(): string
    {
        return 'Tagihan dengan '.count($this->items).' baris';
    }
}
