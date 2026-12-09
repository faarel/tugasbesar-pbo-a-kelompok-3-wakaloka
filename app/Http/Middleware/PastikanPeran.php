<?php

namespace App\Http\Middleware;

use App\Domain\Enums\PeranPengguna;
use App\Domain\Exceptions\AksesDitolakException;
use Closure;
use Illuminate\Http\Request;

/** Contoh pemakaian di rute: peran:petugas (BR-10). */
class PastikanPeran
{
    public function handle(Request $request, Closure $next, string $peran)
    {
        if ($request->attributes->get('pengguna')->peran !== PeranPengguna::from($peran)) {
            throw new AksesDitolakException($peran);
        }

        return $next($request);
    }
}
