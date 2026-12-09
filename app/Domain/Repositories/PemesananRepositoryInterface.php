<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Pemesanan;
use App\Domain\Entities\Tiket;

interface PemesananRepositoryInterface
{
    /** Menyimpan pemesanan, rincian produk, dan tiketnya dalam satu transaksi. */
    public function simpan(Pemesanan $pemesanan, Tiket $tiketBaru): Pemesanan;

    /** @return list<Pemesanan> terbaru lebih dulu */
    public function riwayat(int $idPengguna): array;

    public function cariByTiket(string $idTiket): ?Pemesanan;
}
