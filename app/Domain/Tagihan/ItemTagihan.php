<?php

declare(strict_types=1);

namespace App\Domain\Tagihan;

use App\Domain\Contracts\DapatDihitung;
use InvalidArgumentException;

/** Induk semua baris tagihan (pewarisan). Perhitungan subtotal sama untuk semua turunan. */
abstract class ItemTagihan implements DapatDihitung
{
    public function __construct(
        protected string $nama,
        protected int $hargaSatuan,
        protected int $jumlah,
    ) {
        if ($hargaSatuan < 0 || $jumlah < 1) {
            throw new InvalidArgumentException('Harga tidak boleh negatif dan jumlah minimal 1.');
        }
    }

    abstract public function jenis(): string;

    public function subtotal(): int
    {
        return $this->hargaSatuan * $this->jumlah;
    }

    public function deskripsi(): string
    {
        return "{$this->nama} × {$this->jumlah}";
    }

    public function hargaSatuan(): int
    {
        return $this->hargaSatuan;
    }

    public function jumlah(): int
    {
        return $this->jumlah;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'jenis' => $this->jenis(),
            'nama' => $this->nama,
            'harga_satuan' => $this->hargaSatuan,
            'jumlah' => $this->jumlah,
            'subtotal' => $this->subtotal(),
        ];
    }
}
