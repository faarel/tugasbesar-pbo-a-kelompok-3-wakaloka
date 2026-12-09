<?php

namespace App\Http\Controllers;

use App\Application\Services\AuthService;
use App\Domain\Enums\PeranPengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function daftar(Request $r): JsonResponse
    {
        $d = $r->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'no_telp' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'peran' => ['required', Rule::in(['wisatawan', 'petugas'])],
            'kode_petugas' => ['nullable', 'string'],
        ]);

        $user = $this->auth->daftar($d['nama'], $d['email'], $d['no_telp'], $d['password'], PeranPengguna::from($d['peran']), $d['kode_petugas'] ?? null);

        return response()->json(['data' => $user->toArray()], 201);
    }

    public function login(Request $r): JsonResponse
    {
        $d = $r->validate(['identitas' => ['required', 'string'], 'password' => ['required', 'string']]);
        [$token, $user] = $this->auth->login($d['identitas'], $d['password']);

        return response()->json(['data' => ['token' => $token, 'tipe' => 'Bearer', 'pengguna' => $user->toArray()]]);
    }

    public function saya(Request $r): JsonResponse
    {
        return response()->json(['data' => $r->attributes->get('pengguna')->toArray()]);
    }
}
