<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Contracts\JamInterface;
use App\Domain\Entities\Pemesanan;
use App\Domain\Entities\Pengguna;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Exceptions\AksesDitolakException;
use App\Domain\Exceptions\TiketSudahDigunakanException;
use App\Domain\Exceptions\TiketTidakDitemukanException;
use App\Domain\Repositories\PemesananRepositoryInterface;
use App\Domain\Repositories\TiketRepositoryInterface;

class ValidasiTiketService
{
    public function __construct(
        private readonly TiketRepositoryInterface $tiket,
        private readonly PemesananRepositoryInterface $pemesanan,
        private readonly JamInterface $jam,
    ) {
    }

    /** Mencari hanya membaca data; status tidak berubah. */
    public function cari(Pengguna $petugas, string $idTiket): Pemesanan
    {
        $this->pastikanPetugas($petugas);

        return $this->pemesanan->cariByTiket($idTiket) ?? throw new TiketTidakDitemukanException($idTiket);
    }

    public function validasi(Pengguna $petugas, string $idTiket): Pemesanan
    {
        $this->pastikanPetugas($petugas); // BR-10
        $sekarang = $this->jam->sekarang();

        if (! $this->tiket->tandaiTerpakai($idTiket, $sekarang)) {
            // Gagal: cari tahu alasannya agar exception membawa data yang tepat
            $tiket = $this->tiket->cari($idTiket) ?? throw new TiketTidakDitemukanException($idTiket);
            $tiket->pastikanBisaDivalidasi($sekarang);

            throw new TiketSudahDigunakanException($idTiket); // dipakai petugas lain pada saat yang sama
        }

        return $this->pemesanan->cariByTiket($idTiket) ?? throw new TiketTidakDitemukanException($idTiket);
    }

    private function pastikanPetugas(Pengguna $user): void
    {
        if (! $user->peran->bolehMemvalidasi()) {
            throw new AksesDitolakException(PeranPengguna::Petugas->value);
        }
    }
}
