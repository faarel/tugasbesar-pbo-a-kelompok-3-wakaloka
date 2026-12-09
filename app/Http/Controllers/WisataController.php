<?php

namespace App\Http\Controllers;

use App\Domain\Entities\Wisata;
use App\Domain\Exceptions\WisataTidakDitemukanException;
use App\Domain\Repositories\WisataRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WisataController extends Controller
{
    public function __construct(private readonly WisataRepositoryInterface $wisata)
    {
    }

    public function index(Request $r): JsonResponse
    {
        $daftar = $this->wisata->semua($r->query('q'));

        return response()->json(['data' => array_map(fn (Wisata $w) => $w->toArray(), $daftar), 'jumlah' => count($daftar)]);
    }

    public function show(int $id): JsonResponse
    {
        $w = $this->wisata->cari($id) ?? throw new WisataTidakDitemukanException($id);

        return response()->json(['data' => $w->toArray()]);
    }
}
