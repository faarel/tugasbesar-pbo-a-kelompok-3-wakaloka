<?php

namespace App\Http\Middleware;

use App\Application\Services\AuthService;
use App\Domain\Exceptions\TidakTerautentikasiException;
use Closure;
use Illuminate\Http\Request;

/** Membaca header "Authorization: Bearer <token>" dan menaruh pengguna yang cocok pada request. */
class AutentikasiToken
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $pengguna = $this->auth->autentikasi($request->bearerToken()) ?? throw new TidakTerautentikasiException();
        $request->attributes->set('pengguna', $pengguna);

        return $next($request);
    }
}
