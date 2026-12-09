<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Pengguna;

interface PenggunaRepositoryInterface
{
    public function cariByIdentitas(string $emailAtauTelp): ?Pengguna;

    public function cariByTokenHash(string $tokenHash): ?Pengguna;

    public function emailAda(string $email): bool;

    public function telpAda(string $noTelp): bool;

    public function simpan(Pengguna $pengguna): Pengguna;

    public function simpanTokenHash(int $idPengguna, string $tokenHash): void;
}
