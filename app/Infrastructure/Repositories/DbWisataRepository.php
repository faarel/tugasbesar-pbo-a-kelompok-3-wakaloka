<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\ProdukUmkm;
use App\Domain\Entities\Wisata;
use App\Domain\Repositories\WisataRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DbWisataRepository implements WisataRepositoryInterface
{
    public function semua(?string $kataKunci = null): array
    {
        $baris = DB::table('wisata')
            ->when($kataKunci !== null && $kataKunci !== '', fn ($q) => $q->where('nama_wisata', 'like', '%'.$kataKunci.'%'))
            ->orderBy('id_wisata')->get();

        return $this->rakit($baris);
    }

    public function cari(int $idWisata): ?Wisata
    {
        $baris = DB::table('wisata')->where('id_wisata', $idWisata)->get();

        return $this->rakit($baris)[0] ?? null;
    }

    /** @return list<Wisata> */
    private function rakit($baris): array
    {
        $produk = DB::table('produk_umkm')->whereIn('id_wisata', $baris->pluck('id_wisata'))->orderBy('id_produk')->get()->groupBy('id_wisata');

        return $baris->map(fn ($w) => new Wisata(
            (int) $w->id_wisata, $w->nama_wisata, $w->kategori, $w->deskripsi, (int) $w->harga_tiket, (float) $w->rating, $w->foto,
            ($produk[$w->id_wisata] ?? collect())->map(fn ($p) => new ProdukUmkm((int) $p->id_produk, (int) $p->id_wisata, $p->nama_produk, (int) $p->harga))->all(),
        ))->all();
    }
}
