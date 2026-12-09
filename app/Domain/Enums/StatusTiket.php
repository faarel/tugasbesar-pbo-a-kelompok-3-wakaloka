<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use App\Domain\ValueObjects\MasaBerlaku;
use DateTimeImmutable;

/** Status tiket beserta perilakunya. Yang disimpan di database hanya aktif dan terpakai. */
enum StatusTiket: string
{
    case Aktif = 'aktif';
    case Terpakai = 'terpakai';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Belum digunakan',
            self::Terpakai => 'Sudah digunakan',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    public function bisaDivalidasi(): bool
    {
        return $this === self::Aktif;
    }

    /** Status sebenarnya: kedaluwarsa tidak disimpan, tetapi dihitung dari masa berlaku. */
    public static function hitung(self $tersimpan, MasaBerlaku $masa, DateTimeImmutable $sekarang): self
    {
        if ($tersimpan === self::Terpakai) {
            return self::Terpakai;
        }

        return $masa->sudahLewat($sekarang) ? self::Kedaluwarsa : self::Aktif;
    }
}
