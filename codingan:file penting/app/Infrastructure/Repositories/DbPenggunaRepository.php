<?php

declare(strict_types=1);

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Pengguna;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Repositories\PenggunaRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class DbPenggunaRepository implements PenggunaRepositoryInterface
{
    public function cariByIdentitas(string $emailAtauTelp): ?Pengguna
    {
        $r = DB::table('pengguna')->where('email', $emailAtauTelp)->orWhere('no_telp', $emailAtauTelp)->first();

        return $r ? $this->peta($r) : null;
    }

    public function cariByTokenHash(string $tokenHash): ?Pengguna
    {
        $r = DB::table('pengguna')->where('token_hash', $tokenHash)->first();

        return $r ? $this->peta($r) : null;
    }

    public function emailAda(string $email): bool
    {
        return DB::table('pengguna')->where('email', $email)->exists();
    }

    public function telpAda(string $noTelp): bool
    {
        return DB::table('pengguna')->where('no_telp', $noTelp)->exists();
    }

    public function simpan(Pengguna $pengguna): Pengguna
    {
        $id = DB::table('pengguna')->insertGetId([
            'nama' => $pengguna->nama,
            'email' => $pengguna->email,
            'no_telp' => $pengguna->noTelp,
            'password_hash' => $pengguna->passwordHash,
            'peran' => $pengguna->peran->value,
        ]);

        return $pengguna->denganId((int) $id);
    }

    public function simpanTokenHash(int $idPengguna, string $tokenHash): void
    {
        DB::table('pengguna')->where('id_pengguna', $idPengguna)->update(['token_hash' => $tokenHash]);
    }

    private function peta(object $r): Pengguna
    {
        return new Pengguna((int) $r->id_pengguna, $r->nama, $r->email, $r->no_telp, $r->password_hash, PeranPengguna::from($r->peran));
    }
}
