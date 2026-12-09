<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Contracts\JamInterface;
use App\Domain\Entities\Pemesanan;
use App\Domain\Entities\Pengguna;
use App\Domain\Entities\Tiket;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Exceptions\AksesDitolakException;
use App\Domain\Exceptions\ProdukBukanMilikWisataException;
use App\Domain\Exceptions\TanggalKunjunganTidakValidException;
use App\Domain\Exceptions\TiketTidakDitemukanException;
use App\Domain\Exceptions\WisataTidakDitemukanException;
use App\Domain\Repositories\PemesananRepositoryInterface;
use App\Domain\Repositories\WisataRepositoryInterface;
use App\Domain\Tagihan\Tagihan;
use App\Domain\ValueObjects\MasaBerlaku;
use DateTimeImmutable;

class PemesananService
{
    public function __construct(
        private readonly WisataRepositoryInterface $wisata,
        private readonly PemesananRepositoryInterface $pemesanan,
        private readonly JamInterface $jam,
    ) {
    }

    /** @param list<array{id_produk:int,jumlah:int}> $produk */
    public function buat(Pengguna $user, int $idWisata, DateTimeImmutable $kunjungan, int $jumlahOrang, array $produk = []): Pemesanan
    {
        if (! $user->peran->bolehMemesan()) {
            throw new AksesDitolakException(PeranPengguna::Wisatawan->value);
        }

        $sekarang = $this->jam->sekarang();
        if ($kunjungan->format('Y-m-d') < $sekarang->format('Y-m-d')) {
            throw new TanggalKunjunganTidakValidException($kunjungan->format('Y-m-d'));
        }

        $wisata = $this->wisata->cari($idWisata) ?? throw new WisataTidakDitemukanException($idWisata);

        // Produk yang sama dipilih dua kali digabung menjadi satu baris
        $jumlahPerProduk = [];
        foreach ($produk as $baris) {
            $id = (int) $baris['id_produk'];
            $jumlahPerProduk[$id] = ($jumlahPerProduk[$id] ?? 0) + (int) $baris['jumlah'];
        }

        $tagihan = Tagihan::untuk($wisata->nama, $wisata->hargaTiket, $jumlahOrang); // harga diambil dari database (BR-03)
        foreach ($jumlahPerProduk as $idProduk => $jumlah) {
            $p = $wisata->produkDenganId($idProduk) ?? throw new ProdukBukanMilikWisataException($idProduk, $idWisata); // BR-02
            $tagihan->tambahProduk($p->id, $p->nama, $p->harga, $jumlah);
        }

        $pemesanan = new Pemesanan(null, $user->id, $user->nama, $wisata->id, $wisata->nama, $sekarang, $kunjungan, $tagihan);

        return $this->pemesanan->simpan($pemesanan, Tiket::baru(MasaBerlaku::dariKunjungan($kunjungan)));
    }

    /** @return list<Pemesanan> */
    public function riwayat(Pengguna $user): array
    {
        return $this->pemesanan->riwayat($user->id);
    }

    /** Pengguna hanya bisa melihat tiketnya sendiri; tiket orang lain diperlakukan seperti tidak ada (BR-08). */
    public function tiketMilik(Pengguna $user, string $idTiket): Pemesanan
    {
        $p = $this->pemesanan->cariByTiket($idTiket);
        if (! $p || ! $p->milikPengguna($user->id)) {
            throw new TiketTidakDitemukanException($idTiket);
        }

        return $p;
    }
}
