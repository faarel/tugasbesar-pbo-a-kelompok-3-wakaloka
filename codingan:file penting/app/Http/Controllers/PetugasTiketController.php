<?php

namespace App\Http\Controllers;

use App\Application\Services\ValidasiTiketService;
use App\Domain\Contracts\JamInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PetugasTiketController extends Controller
{
    public function __construct(private readonly ValidasiTiketService $layanan, private readonly JamInterface $jam)
    {
    }

    /** Hanya membaca: status tiket tidak berubah. */
    public function cari(Request $r, string $id): JsonResponse
    {
        $p = $this->layanan->cari($r->attributes->get('pengguna'), $id);

        return response()->json(['data' => $p->toArray($this->jam->sekarang())]);
    }

    public function validasi(Request $r, string $id): JsonResponse
    {
        $p = $this->layanan->validasi($r->attributes->get('pengguna'), $id);

        return response()->json([
            'pesan' => 'Tiket berhasil divalidasi dan sekarang ditandai digunakan.',
            'data' => $p->toArray($this->jam->sekarang()),
        ]);
    }
}
