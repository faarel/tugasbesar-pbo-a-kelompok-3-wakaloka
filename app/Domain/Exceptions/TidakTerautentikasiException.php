<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

final class TidakTerautentikasiException extends WakalokaException
{
    public function __construct()
    {
        parent::__construct("Token tidak ada atau tidak valid. Masuk terlebih dahulu.");
    }

    public function status(): int
    {
        return 401;
    }

    public function kode(): string
    {
        return 'tidak_terautentikasi';
    }
}
