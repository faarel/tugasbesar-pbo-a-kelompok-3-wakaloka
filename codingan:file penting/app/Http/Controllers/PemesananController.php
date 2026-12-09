<?php

namespace App\Http\Controllers;

use App\Application\Services\PemesananService;
use App\Domain\Contracts\JamInterface;
use App\Domain\Entities\Pemesanan;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PemesananController extends Controller
{
    public function __construct(private readonly PemesananService $layanan, private readonly JamInterface $jam)
    {
    }

    public function store(Request $r): JsonResponse
    {
        $d = $r->validate([
            'id_wisata' => ['required', 'integer'],
            'tgl_kunjungan' => ['required', 'date_format:Y-m-d'], // tanggal yang tidak ada (30 Februari) ditolak di sini
            'jumlah_orang' => ['required', 'integer', 'min:1', 'max:50'],
            'produk' => ['nullable', 'array'],
            'produk.*.id_produk' => ['required', 'integer'],
            'produk.*.jumlah' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $sekarang = $this->jam->sekarang();
        $kunjungan = DateTimeImmutable::createFromFormat('!Y-m-d', $d['tgl_kunjungan'], $sekarang->getTimezone());

        $p = $this->layanan->buat($r->attributes->get('pengguna'), (int) $d['id_wisata'], $kunjungan, (int) $d['jumlah_orang'], $d['produk'] ?? []);

        return response()->json(['data' => $p->toArray($sekarang)], 201);
    }

    public function index(Request $r): JsonResponse
    {
        $sekarang = $this->jam->sekarang();
        $daftar = $this->layanan->riwayat($r->attributes->get('pengguna'));

        return response()->json(['data' => array_map(fn (Pemesanan $p) => $p->toArray($sekarang), $daftar), 'jumlah' => count($daftar)]);
    }

    public function tiket(Request $r, string $id): JsonResponse
    {
        $p = $this->layanan->tiketMilik($r->attributes->get('pengguna'), $id);

        return response()->json(['data' => $p->toArray($this->jam->sekarang())]);
    }
}
