<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Tagihan\ItemTagihan;
use App\Domain\Tagihan\Tagihan;
use DateTimeImmutable;

/** Satu pemesanan memiliki satu tagihan (komposisi) dan menghasilkan satu tiket. */
final class Pemesanan
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $idPengguna,
        public readonly string $namaPemesan,
        public readonly int $idWisata,
        public readonly string $namaWisata,
        public readonly DateTimeImmutable $tglPesan,
        public readonly DateTimeImmutable $tglKunjungan,
        public readonly Tagihan $tagihan,
        public readonly ?Tiket $tiket = null,
    ) {
    }

    public function total(): int
    {
        return $this->tagihan->subtotal();
    }

    public function jumlahOrang(): int
    {
        return $this->tagihan->jumlahOrang();
    }

    public function hargaTiket(): int
    {
        return $this->tagihan->hargaTiket();
    }

    public function milikPengguna(int $idPengguna): bool
    {
        return $this->idPengguna === $idPengguna; // BR-08
    }

    public function disimpan(int $id, Tiket $tiket): self
    {
        return new self($id, $this->idPengguna, $this->namaPemesan, $this->idWisata, $this->namaWisata, $this->tglPesan, $this->tglKunjungan, $this->tagihan, $tiket);
    }

    public function toArray(DateTimeImmutable $sekarang): array
    {
        return [
            'id_pemesanan' => $this->id,
            'pemesan' => $this->namaPemesan,
            'wisata' => ['id_wisata' => $this->idWisata, 'nama_wisata' => $this->namaWisata],
            'tgl_kunjungan' => $this->tglKunjungan->format('Y-m-d'),
            'jumlah_orang' => $this->jumlahOrang(),
            'rincian' => array_map(fn (ItemTagihan $i) => $i->toArray(), $this->tagihan->items()),
            'total' => $this->total(),
            'tiket' => $this->tiket?->toArray($sekarang),
        ];
    }
}
