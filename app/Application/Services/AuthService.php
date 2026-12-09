<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Domain\Entities\Pengguna;
use App\Domain\Enums\PeranPengguna;
use App\Domain\Exceptions\AkunSudahTerdaftarException;
use App\Domain\Exceptions\KodePetugasSalahException;
use App\Domain\Exceptions\KredensialTidakValidException;
use App\Domain\Repositories\PenggunaRepositoryInterface;

class AuthService
{
    public function __construct(
        private readonly PenggunaRepositoryInterface $pengguna,
        private readonly string $kodePetugas = '',
    ) {
    }

    public function daftar(string $nama, string $email, string $noTelp, string $password, PeranPengguna $peran, ?string $kode): Pengguna
    {
        // BR-12: peran petugas hanya berhasil dengan kode yang benar
        if ($peran === PeranPengguna::Petugas && ($this->kodePetugas === '' || ! hash_equals($this->kodePetugas, (string) $kode))) {
            throw new KodePetugasSalahException();
        }
        // BR-11: email dan nomor telepon unik
        if ($this->pengguna->emailAda($email)) {
            throw new AkunSudahTerdaftarException('Email');
        }
        if ($this->pengguna->telpAda($noTelp)) {
            throw new AkunSudahTerdaftarException('Nomor telepon');
        }

        return $this->pengguna->simpan(new Pengguna(null, $nama, $email, $noTelp, password_hash($password, PASSWORD_BCRYPT), $peran));
    }

    /** @return array{0:string,1:Pengguna} token polos (hanya dikirim sekali) dan pengguna */
    public function login(string $identitas, string $password): array
    {
        $user = $this->pengguna->cariByIdentitas($identitas);
        // Pesan sama untuk akun tidak ada maupun sandi salah, supaya tidak membocorkan data akun
        if (! $user || ! password_verify($password, $user->passwordHash)) {
            throw new KredensialTidakValidException();
        }

        $token = bin2hex(random_bytes(32));
        $this->pengguna->simpanTokenHash($user->id, self::hashToken($token));

        return [$token, $user];
    }

    public function autentikasi(?string $token): ?Pengguna
    {
        return $token ? $this->pengguna->cariByTokenHash(self::hashToken($token)) : null;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token); // yang disimpan di database hanya hash-nya
    }
}
