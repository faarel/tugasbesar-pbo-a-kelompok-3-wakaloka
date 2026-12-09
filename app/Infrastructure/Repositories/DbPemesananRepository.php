<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Pemesanan;
use App\Domain\Entities\Tiket;
use App\Domain\Enums\StatusTiket;
use App\Domain\Repositories\PemesananRepositoryInterface;
use App\Domain\Tagihan\ItemProdukUmkm;
use App\Domain\Tagihan\Tagihan;
use App\Domain\ValueObjects\MasaBerlaku;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class DbPemesananRepository implements PemesananRepositoryInterface
{
    public function simpan(Pemesanan $pemesanan, Tiket $tiketBaru): Pemesanan
    {
        return DB::transaction(function () use ($pemesanan, $tiketBaru) {
            $id = (int) DB::table('pemesanan')->insertGetId([
                'id_pengguna' => $pemesanan->idPengguna,
                'id_wisata' => $pemesanan->idWisata,
                'tgl_pesan' => $pemesanan->tglPesan->format('Y-m-d H:i:s'),
                'tgl_kunjungan' => $pemesanan->tglKunjungan->format('Y-m-d'),
                'jumlah_orang' => $pemesanan->jumlahOrang(),
                'harga_tiket' => $pemesanan->hargaTiket(), // salinan harga saat dipesan (BR-09)
                'total' => $pemesanan->total(),
            ]);

            foreach ($pemesanan->tagihan->produk() as $item) {
                DB::table('detail_produk_pesanan')->insert([
                    'id_pemesanan' => $id,
                    'id_produk' => $item->idProduk(),
                    'jumlah' => $item->jumlah(),
                    'harga_satuan' => $item->hargaSatuan(),
                ]);
            }

            $tiket = $tiketBaru->untukPemesanan($id);
            DB::table('tiket')->insert([
                'id_tiket' => $tiket->id,
                'id_pemesanan' => $id,
                'status_tiket' => $tiket->status->value,
                'tgl_berlaku' => $tiket->masaBerlaku->akhirTeks(),
            ]);

            return $pemesanan->disimpan($id, $tiket);
        });
    }

    public function riwayat(int $idPengguna): array
    {
        return $this->rakit($this->dasar()->where('p.id_pengguna', $idPengguna)->orderByDesc('p.id_pemesanan')->get());
    }

    public function cariByTiket(string $idTiket): ?Pemesanan
    {
        return $this->rakit($this->dasar()->where('t.id_tiket', $idTiket)->get())[0] ?? null;
    }

    private function dasar()
    {
        return DB::table('pemesanan as p')
            ->join('tiket as t', 't.id_pemesanan', '=', 'p.id_pemesanan')
            ->join('wisata as w', 'w.id_wisata', '=', 'p.id_wisata')
            ->join('pengguna as u', 'u.id_pengguna', '=', 'p.id_pengguna')
            ->select('p.*', 'w.nama_wisata', 'u.nama as nama_pemesan', 't.id_tiket', 't.status_tiket', 't.tgl_berlaku');
    }

    /** @return list<Pemesanan> */
    private function rakit(Collection $baris): array
    {
        $detail = DB::table('detail_produk_pesanan as d')
            ->join('produk_umkm as k', 'k.id_produk', '=', 'd.id_produk')
            ->whereIn('d.id_pemesanan', $baris->pluck('id_pemesanan'))
            ->select('d.*', 'k.nama_produk')->orderBy('d.id_produk')->get()->groupBy('id_pemesanan');

        return $baris->map(function ($r) use ($detail) {
            $tagihan = Tagihan::untuk($r->nama_wisata, (int) $r->harga_tiket, (int) $r->jumlah_orang);
            foreach ($detail[$r->id_pemesanan] ?? [] as $d) {
                $tagihan->tambahProduk((int) $d->id_produk, $d->nama_produk, (int) $d->harga_satuan, (int) $d->jumlah);
            }
            $tiket = new Tiket($r->id_tiket, (int) $r->id_pemesanan, StatusTiket::from($r->status_tiket), new MasaBerlaku(new DateTimeImmutable($r->tgl_berlaku)));

            return new Pemesanan((int) $r->id_pemesanan, (int) $r->id_pengguna, $r->nama_pemesan, (int) $r->id_wisata, $r->nama_wisata,
                new DateTimeImmutable($r->tgl_pesan), new DateTimeImmutable($r->tgl_kunjungan), $tagihan, $tiket);
        })->all();
    }
}
