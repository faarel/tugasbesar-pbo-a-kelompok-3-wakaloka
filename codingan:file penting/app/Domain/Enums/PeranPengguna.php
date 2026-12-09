<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum PeranPengguna: string
{
    case Wisatawan = 'wisatawan';
    case Petugas = 'petugas';

    public function bolehMemesan(): bool
    {
        return $this === self::Wisatawan;
    }

    public function bolehMemvalidasi(): bool
    {
        return $this === self::Petugas;
    }

    public function label(): string
    {
        return $this === self::Petugas ? 'Petugas Loket' : 'Wisatawan';
    }
}
