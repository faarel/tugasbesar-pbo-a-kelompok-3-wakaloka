<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Domain\Entities\Pemesanan;
use App\Domain\Entities\Tiket;
use App\Domain\Enums\StatusTiket;
use App\Domain\Repositories\PemesananRepositoryInterface;
use App\Domain\Repositories\TiketRepositoryInterface;
use DateTimeImmutable;

/** Menyimpan pemesanan sekaligus tiketnya; juga dipakai sebagai TiketRepositoryInterface agar keduanya berbagi data. */
final class InMemoryPemesananRepository implements PemesananRepositoryInterface, TiketRepositoryInterface
{
    /** @var array<int,Pemesanan> */
    public array $data = [];
    private int $urut = 0;

    public function simpan(Pemesanan $pemesanan, Tiket $tiketBaru): Pemesanan
    {
        $id = ++$this->urut;
        $this->data[$id] = $pemesanan->disimpan($id, $tiketBaru->untukPemesanan($id));

        return $this->data[$id];
    }

    public function riwayat(int $idPengguna): array
    {
        return array_values(array_reverse(array_filter($this->data, fn (Pemesanan $p) => $p->idPengguna === $idPengguna)));
    }

    public function cariByTiket(string $idTiket): ?Pemesanan
    {
        foreach ($this->data as $p) {
            if ($p->tiket?->id === $idTiket) {
                return $p;
            }
        }

        return null;
    }

    public function cari(string $idTiket): ?Tiket
    {
        return $this->cariByTiket($idTiket)?->tiket;
    }

    public function tandaiTerpakai(string $idTiket, DateTimeImmutable $sekarang): bool
    {
        $p = $this->cariByTiket($idTiket);
        if (! $p || $p->tiket->status !== StatusTiket::Aktif || $p->tiket->masaBerlaku->sudahLewat($sekarang)) {
            return false;
        }
        $this->data[$p->id] = $p->disimpan($p->id, new Tiket($p->tiket->id, $p->id, StatusTiket::Terpakai, $p->tiket->masaBerlaku));

        return true;
    }
}
