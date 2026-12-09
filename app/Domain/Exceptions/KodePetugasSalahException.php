<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class KodePetugasSalahException extends WakalokaException
{
    public function __construct()
    {
        parent::__construct("Kode petugas tidak benar atau pendaftaran petugas belum diaktifkan.");
    }

    public function status(): int
    {
        return 422;
    }

    public function kode(): string
    {
        return 'kode_petugas_salah';
    }
}
